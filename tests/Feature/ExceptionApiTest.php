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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesCargoData;
use Tests\TestCase;

/**
 * API-level exception tests. The request field names (type, severity,
 * description, status) follow the SPEC; adjust here if the API differs.
 */
class ExceptionApiTest extends TestCase
{
    use RefreshDatabase, CreatesCargoData;

    private User $operator;
    private User $customer;
    private User $otherCustomer;
    private Shipment $shipment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = $this->makeUser(UserRole::OPERATOR, 'operator@test.test');
        $this->customer = $this->makeUser(UserRole::CUSTOMER, 'customer@test.test');
        $this->otherCustomer = $this->makeUser(UserRole::CUSTOMER, 'other@test.test');
        $this->shipment = $this->makeShipment($this->customer, $this->operator);
    }

    private function payload(): array
    {
        return [
            'type' => 'CUSTOMS_HOLD',
            'severity' => 'MEDIUM',
            'description' => 'Held at customs for document inspection.',
        ];
    }

    private function existingException(): ShipmentException
    {
        return app(ExceptionService::class)->createException($this->shipment, $this->operator, [
            'type' => ExceptionType::WEATHER_DELAY,
            'severity' => Severity::LOW,
            'description' => 'Storm near the port.',
        ]);
    }

    public function test_operator_can_create_exception_through_api(): void
    {
        Sanctum::actingAs($this->operator);

        $this->postJson("/api/shipments/{$this->shipment->id}/exceptions", $this->payload())
            ->assertSuccessful();

        $this->assertDatabaseHas('shipment_exceptions', [
            'shipment_id' => $this->shipment->id,
            'status' => 'OPEN',
        ]);
    }

    public function test_customer_cannot_create_exception(): void
    {
        Sanctum::actingAs($this->customer);

        $this->postJson("/api/shipments/{$this->shipment->id}/exceptions", $this->payload())
            ->assertForbidden();

        $this->assertDatabaseCount('shipment_exceptions', 0);
    }

    public function test_guest_cannot_access_exceptions(): void
    {
        $this->getJson("/api/shipments/{$this->shipment->id}/exceptions")->assertUnauthorized();
    }

    public function test_owner_can_list_exceptions_but_other_customer_cannot(): void
    {
        $this->existingException();

        Sanctum::actingAs($this->customer);
        $this->getJson("/api/shipments/{$this->shipment->id}/exceptions")->assertOk();

        Sanctum::actingAs($this->otherCustomer);
        $response = $this->getJson("/api/shipments/{$this->shipment->id}/exceptions");
        $this->assertContains($response->status(), [403, 404]);
    }

    public function test_operator_can_move_exception_to_investigating(): void
    {
        $exception = $this->existingException();

        Sanctum::actingAs($this->operator);

        $this->patchJson("/api/exceptions/{$exception->id}", ['status' => 'INVESTIGATING'])
            ->assertSuccessful();

        $this->assertSame(ExceptionStatus::INVESTIGATING, $exception->fresh()->status);
    }

    public function test_customer_cannot_change_exception_status(): void
    {
        $exception = $this->existingException();

        Sanctum::actingAs($this->customer);

        $this->patchJson("/api/exceptions/{$exception->id}", ['status' => 'INVESTIGATING'])
            ->assertForbidden();

        $this->assertSame(ExceptionStatus::OPEN, $exception->fresh()->status);
    }

    public function test_invalid_status_transition_returns_422_not_500(): void
    {
        $exception = $this->existingException();
        $service = app(ExceptionService::class);
        $service->transitionStatus($exception, ExceptionStatus::INVESTIGATING, $this->operator);
        $service->transitionStatus($exception, ExceptionStatus::RESOLVED, $this->operator);

        Sanctum::actingAs($this->operator);

        $this->patchJson("/api/exceptions/{$exception->id}", ['status' => 'OPEN'])
            ->assertStatus(422);
    }
}
