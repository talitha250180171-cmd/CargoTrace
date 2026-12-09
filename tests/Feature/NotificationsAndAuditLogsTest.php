<?php

namespace Tests\Feature;

use App\Enums\ExceptionType;
use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\CarrierService;
use App\Services\EtaService;
use App\Services\ExceptionService;
use App\Services\LocationService;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\Concerns\CreatesCargoData;
use Tests\TestCase;

class NotificationsAndAuditLogsTest extends TestCase
{
    use CreatesCargoData;
    use RefreshDatabase;

    public function test_guest_cannot_access_notifications_or_audit_logs(): void
    {
        $user = User::factory()->create();
        $notification = Notification::create([
            'user_id' => $user->id,
            'type' => 'TEST_ALERT',
            'message' => 'Guest should not see this.',
        ]);

        $this->get(route('notifications.index'))->assertRedirect(route('login'));
        $this->patch(route('notifications.read', $notification))->assertRedirect(route('login'));
        $this->get(route('admin.audit-logs.index'))->assertRedirect(route('login'));
    }

    public function test_user_only_sees_own_notifications_with_status_and_details(): void
    {
        $customerA = User::factory()->create(['role' => UserRole::CUSTOMER]);
        $customerB = User::factory()->create(['role' => UserRole::CUSTOMER]);

        Notification::create([
            'user_id' => $customerA->id,
            'type' => 'SHIPMENT_EXCEPTION_CREATED',
            'message' => 'Notifikasi milik Customer A',
            'read_at' => null,
        ]);

        Notification::create([
            'user_id' => $customerA->id,
            'type' => 'STATUS_INFO',
            'message' => 'Notifikasi sudah dibaca A',
            'read_at' => now()->subHour(),
        ]);

        Notification::create([
            'user_id' => $customerB->id,
            'type' => 'SECRET_B',
            'message' => 'Notifikasi rahasia Customer B',
            'read_at' => null,
        ]);

        $response = $this->actingAs($customerA)->get(route('notifications.index'));

        $response->assertOk()
            ->assertSee('SHIPMENT_EXCEPTION_CREATED')
            ->assertSee('Notifikasi milik Customer A')
            ->assertSee('Unread')
            ->assertSee('Notifikasi sudah dibaca A')
            ->assertSee('Read')
            ->assertDontSee('Notifikasi rahasia Customer B');
    }

    public function test_user_can_mark_own_notification_as_read_but_not_others(): void
    {
        $customerA = User::factory()->create(['role' => UserRole::CUSTOMER]);
        $customerB = User::factory()->create(['role' => UserRole::CUSTOMER]);

        $ownNotification = Notification::create([
            'user_id' => $customerA->id,
            'type' => 'DELAY_ALERT',
            'message' => 'Own alert',
            'read_at' => null,
        ]);

        $otherNotification = Notification::create([
            'user_id' => $customerB->id,
            'type' => 'DELAY_ALERT',
            'message' => 'Other alert',
            'read_at' => null,
        ]);

        $this->actingAs($customerA)
            ->patch(route('notifications.read', $ownNotification))
            ->assertRedirect(route('notifications.index'));

        $this->assertNotNull($ownNotification->fresh()->read_at);

        $this->actingAs($customerA)
            ->patch(route('notifications.read', $otherNotification))
            ->assertForbidden();

        $this->assertNull($otherNotification->fresh()->read_at);
    }

    public function test_non_admin_cannot_access_audit_logs_page(): void
    {
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);
        $operator = User::factory()->operator()->create();

        $this->actingAs($customer)
            ->get(route('admin.audit-logs.index'))
            ->assertForbidden();

        $this->actingAs($operator)
            ->get(route('admin.audit-logs.index'))
            ->assertForbidden();
    }

    public function test_admin_can_view_audit_logs_and_records_are_immutable(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Audit Admin']);
        $operator = User::factory()->operator()->create(['name' => 'Ops Recorder']);
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);

        $shipment = $this->makeShipment($customer, $operator);

        app(ExceptionService::class)->createException($shipment, $operator, [
            'type' => ExceptionType::CUSTOMS_HOLD,
            'severity' => Severity::MEDIUM,
            'description' => 'Customs inspection hold for verification.',
        ]);

        $log = AuditLog::firstOrFail();

        $response = $this->actingAs($admin)->get(route('admin.audit-logs.index'));

        $response->assertOk()
            ->assertSee('SHIPMENT_EXCEPTION_CREATED')
            ->assertSee('ShipmentException')
            ->assertSee((string) $log->entity_id)
            ->assertSee('Ops Recorder')
            ->assertSee('Audit Logs');

        $this->assertFalse(Gate::forUser($admin)->allows('update', $log));
        $this->assertFalse(Gate::forUser($admin)->allows('delete', $log));

        $this->expectException(DomainException::class);
        $log->delete();
    }

    public function test_audit_log_model_blocks_updating(): void
    {
        $admin = User::factory()->admin()->create();

        $log = AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'MANUAL_TEST_LOG',
            'entity_type' => Shipment::class,
            'entity_id' => 99,
            'new_values' => ['status' => 'CREATED'],
        ]);

        $this->expectException(DomainException::class);
        $log->update(['action' => 'TAMPERED_ACTION']);
    }

    public function test_delay_notifications_are_created_once_for_owner_and_operators_only(): void
    {
        config()->set('cargotrace.scenario.delay_threshold_hours', 12);

        $operator = User::factory()->operator()->create();
        $customerOwner = User::factory()->create(['role' => UserRole::CUSTOMER]);
        $otherCustomer = User::factory()->create(['role' => UserRole::CUSTOMER]);
        $admin = User::factory()->admin()->create();

        $expected = now()->addDays(5)->startOfMinute();
        $shipment = $this->makeShipment($customerOwner, $operator, [
            'expected_arrival' => $expected,
            'estimated_arrival' => $expected->copy()->addHours(15),
        ]);

        // Threshold-meeting delay triggers SHIPMENT_DELAYED for owner and operators.
        $etaService = app(EtaService::class);
        $etaService->calculateAndUpdate($shipment);

        $this->assertSame(1, Notification::where('user_id', $customerOwner->id)->where('type', 'SHIPMENT_DELAYED')->count());
        $this->assertSame(1, Notification::where('user_id', $operator->id)->where('type', 'SHIPMENT_DELAYED')->count());
        $this->assertSame(0, Notification::where('user_id', $otherCustomer->id)->count());
        $this->assertSame(0, Notification::where('user_id', $admin->id)->where('type', 'SHIPMENT_DELAYED')->count());

        // Repeating calculation with the exact same delay condition does not duplicate notifications.
        $etaService->calculateAndUpdate($shipment->fresh());
        $this->assertSame(1, Notification::where('user_id', $customerOwner->id)->where('type', 'SHIPMENT_DELAYED')->count());
        $this->assertSame(1, Notification::where('user_id', $operator->id)->where('type', 'SHIPMENT_DELAYED')->count());

        // Viewing pages (GET requests) never creates extra notifications.
        $this->actingAs($customerOwner)->get(route('dashboard'))->assertOk();
        $this->actingAs($customerOwner)->get(route('shipments.show', $shipment->id))->assertOk();
        $this->assertSame(1, Notification::where('user_id', $customerOwner->id)->where('type', 'SHIPMENT_DELAYED')->count());
    }

    public function test_minor_delay_below_threshold_does_not_create_delay_notification(): void
    {
        config()->set('cargotrace.scenario.delay_threshold_hours', 12);

        $operator = User::factory()->operator()->create();
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);

        $expected = now()->addDays(5)->startOfMinute();
        $shipment = $this->makeShipment($customer, $operator, [
            'expected_arrival' => $expected,
            'estimated_arrival' => $expected->copy()->addHours(4),
        ]);

        app(EtaService::class)->calculateAndUpdate($shipment);

        $this->assertSame(0, Notification::where('type', 'SHIPMENT_DELAYED')->count());
    }

    public function test_broader_audit_logging_records_core_actions_without_secrets(): void
    {
        $admin = User::factory()->admin()->create();
        $operator = User::factory()->operator()->create();
        $customer = User::factory()->create(['role' => UserRole::CUSTOMER]);

        $this->actingAs($admin);

        $carrier = app(CarrierService::class)->create([
            'name' => 'Pacific Freight',
            'code' => 'PFR',
            'contact_email' => 'ops@pacific.test',
            'is_active' => true,
        ]);

        $origin = app(LocationService::class)->create([
            'name' => 'Port Alpha',
            'city' => 'Singapore',
            'country' => 'Singapore',
            'latitude' => 1.26,
            'longitude' => 103.82,
        ]);

        $destination = app(LocationService::class)->create([
            'name' => 'Port Beta',
            'city' => 'Rotterdam',
            'country' => 'Netherlands',
            'latitude' => 51.92,
            'longitude' => 4.47,
        ]);

        $this->actingAs($operator);

        $shipment = app(ShipmentService::class)->create([
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_id' => $origin->id,
            'destination_id' => $destination->id,
            'cargo_type' => 'Electronics',
            'weight_kg' => 500,
            'volume_cbm' => 5,
            'expected_departure' => now()->subDays(2),
            'expected_arrival' => now()->addDays(8),
        ], $operator);

        app(ShipmentService::class)->update($shipment, ['cargo_type' => 'Medical Goods']);

        app(TrackingService::class)->addEvent($shipment->fresh(), [
            'event_type' => 'STATUS_UPDATE',
            'status' => ShipmentStatus::BOOKED->value,
            'location_id' => $origin->id,
            'description' => 'Booking confirmed.',
            'occurred_at' => now()->subHour()->toDateTimeString(),
        ], $operator);

        $this->actingAs($operator)->patch(route('shipments.eta.update', $shipment->id), [
            'estimated_arrival' => now()->addDays(10)->format('Y-m-d\TH:i'),
        ])->assertRedirect(route('shipments.show', $shipment->id));

        foreach ([
            'CARRIER_CREATED',
            'LOCATION_CREATED',
            'SHIPMENT_CREATED',
            'SHIPMENT_UPDATED',
            'TRACKING_EVENT_ADDED',
            'SHIPMENT_STATUS_CHANGED',
            'SHIPMENT_ETA_UPDATED',
        ] as $expectedAction) {
            $this->assertDatabaseHas('audit_logs', ['action' => $expectedAction]);
        }

        // Verify sensitive keys are stripped cleanly by AuditLogService.
        $secretLog = app(AuditLogService::class)->record(
            $admin,
            'USER_TEST_SECRET_CHECK',
            User::class,
            $admin->id,
            ['password' => 'plain-secret', 'token' => 'abc', 'name' => 'Old'],
            ['password' => 'new-secret', 'api_key' => 'xyz', 'name' => 'New']
        );

        $this->assertArrayNotHasKey('password', $secretLog->old_values);
        $this->assertArrayNotHasKey('token', $secretLog->old_values);
        $this->assertArrayNotHasKey('password', $secretLog->new_values);
        $this->assertArrayNotHasKey('api_key', $secretLog->new_values);
        $this->assertSame(['name' => 'Old'], $secretLog->old_values);
        $this->assertSame(['name' => 'New'], $secretLog->new_values);
    }
}
