<?php

namespace Tests\Feature;

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\Severity;
use App\Enums\UserRole;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Services\ExceptionService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCargoData;
use Tests\TestCase;

class ExceptionManagementTest extends TestCase
{
    use RefreshDatabase, CreatesCargoData;

    private User $admin;
    private User $operator;
    private User $customer;
    private User $otherCustomer;
    private Shipment $shipment;
    private ExceptionService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->makeUser(UserRole::ADMIN, 'admin@test.test');
        $this->operator = $this->makeUser(UserRole::OPERATOR, 'operator@test.test');
        $this->customer = $this->makeUser(UserRole::CUSTOMER, 'customer@test.test');
        $this->otherCustomer = $this->makeUser(UserRole::CUSTOMER, 'other@test.test');

        $this->shipment = $this->makeShipment($this->customer, $this->operator);
        $this->service = app(ExceptionService::class);
    }

    private function openException(): ShipmentException
    {
        return $this->service->createException($this->shipment, $this->operator, [
            'type' => ExceptionType::CUSTOMS_HOLD,
            'severity' => Severity::MEDIUM,
            'description' => 'Held at customs for document inspection.',
        ]);
    }

    public function test_new_exception_starts_open_and_has_detection_time(): void
    {
        $exception = $this->openException();

        $this->assertSame(ExceptionStatus::OPEN, $exception->status);
        $this->assertNotNull($exception->detected_at);
        $this->assertNull($exception->resolved_at);
    }

    public function test_creating_exception_writes_audit_log_and_notifies_owner_only(): void
    {
        $exception = $this->openException();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'SHIPMENT_EXCEPTION_CREATED',
            'entity_id' => $exception->id,
            'user_id' => $this->operator->id,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->customer->id,
            'shipment_id' => $this->shipment->id,
            'type' => 'SHIPMENT_EXCEPTION_CREATED',
        ]);

        $this->assertDatabaseMissing('notifications', [
            'user_id' => $this->otherCustomer->id,
        ]);
    }

    public function test_exception_follows_open_investigating_resolved_flow(): void
    {
        $exception = $this->openException();

        $exception = $this->service->transitionStatus(
            $exception,
            ExceptionStatus::INVESTIGATING,
            $this->operator
        );
        $this->assertSame(ExceptionStatus::INVESTIGATING, $exception->status);
        $this->assertNull($exception->resolved_at);

        $exception = $this->service->transitionStatus(
            $exception,
            ExceptionStatus::RESOLVED,
            $this->operator
        );
        $this->assertSame(ExceptionStatus::RESOLVED, $exception->status);
        $this->assertNotNull($exception->resolved_at);
    }

    public function test_status_changes_are_audited_and_customer_is_notified(): void
    {
        $exception = $this->openException();

        $this->service->transitionStatus($exception, ExceptionStatus::INVESTIGATING, $this->operator);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'SHIPMENT_EXCEPTION_STATUS_CHANGED',
            'entity_id' => $exception->id,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->customer->id,
            'type' => 'SHIPMENT_EXCEPTION_STATUS_CHANGED',
        ]);
    }

    public function test_resolved_exception_cannot_be_reopened(): void
    {
        $exception = $this->openException();

        $exception = $this->service->transitionStatus($exception, ExceptionStatus::INVESTIGATING, $this->operator);
        $exception = $this->service->transitionStatus($exception, ExceptionStatus::RESOLVED, $this->operator);

        $this->expectException(DomainException::class);

        $this->service->transitionStatus($exception, ExceptionStatus::OPEN, $this->operator);
    }

    public function test_invalid_web_exception_transition_redirects_with_validation_error_instead_of_500(): void
    {
        $exception = $this->openException();
        $exception = $this->service->transitionStatus($exception, ExceptionStatus::RESOLVED, $this->operator);

        $exceptionsUrl = route('shipments.exceptions.index', $this->shipment->id);

        $response = $this->actingAs($this->operator)
            ->from($exceptionsUrl)
            ->patch(route('shipments.exceptions.update', $exception->id), [
                'status' => ExceptionStatus::OPEN->value,
            ]);

        $response->assertRedirect($exceptionsUrl);
        $response->assertSessionHasErrors('status');
        $this->assertSame(ExceptionStatus::RESOLVED, $exception->fresh()->status);
    }

    public function test_policy_allows_staff_and_blocks_customers_from_managing_exceptions(): void
    {
        $exception = $this->openException();

        foreach ([$this->admin, $this->operator] as $staff) {
            $this->assertTrue($staff->can('create', ShipmentException::class));
            $this->assertTrue($staff->can('update', $exception));
        }

        $this->assertFalse($this->customer->can('create', ShipmentException::class));
        $this->assertFalse($this->customer->can('update', $exception));
    }

    public function test_customer_can_only_view_exceptions_of_own_shipment(): void
    {
        $exception = $this->openException();

        $this->assertTrue($this->customer->can('view', $exception));
        $this->assertFalse($this->otherCustomer->can('view', $exception));
    }

    public function test_nobody_can_delete_an_exception(): void
    {
        $exception = $this->openException();

        $this->assertFalse($this->admin->can('delete', $exception));
        $this->assertFalse($this->operator->can('delete', $exception));
    }

    public function test_admin_and_operator_can_view_and_filter_global_exceptions_page(): void
    {
        $otherShipment = $this->makeShipment($this->otherCustomer, $this->operator, [
            'shipment_number' => 'CT-OTHER-999',
        ]);

        $openCustoms = $this->openException();
        $highWeather = $this->service->createException($otherShipment, $this->operator, [
            'type' => ExceptionType::WEATHER_DELAY,
            'severity' => Severity::HIGH,
            'description' => 'Severe storm warning in Atlantic corridor.',
        ]);
        $this->service->transitionStatus($highWeather, ExceptionStatus::RESOLVED, $this->operator);

        $this->actingAs($this->admin)
            ->get(route('exceptions.index'))
            ->assertOk()
            ->assertSee($this->shipment->shipment_number)
            ->assertSee('CT-OTHER-999')
            ->assertSee($openCustoms->description);

        $this->actingAs($this->operator)
            ->get(route('exceptions.index', [
                'status' => ExceptionStatus::RESOLVED->value,
                'severity' => Severity::HIGH->value,
                'search' => 'CT-OTHER-999',
            ]))
            ->assertOk()
            ->assertSee('CT-OTHER-999')
            ->assertDontSee($openCustoms->description);
    }

    public function test_guest_and_customer_cannot_access_global_exceptions_page(): void
    {
        $this->openException();

        $this->get(route('exceptions.index'))->assertRedirect(route('login'));
        $this->actingAs($this->customer)->get(route('exceptions.index'))->assertForbidden();
    }
}
