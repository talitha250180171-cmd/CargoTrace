<?php

namespace Tests\Feature;

use App\Enums\ExceptionType;
use App\Enums\Severity;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ExceptionService;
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
}
