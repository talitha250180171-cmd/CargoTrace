<?php

namespace Tests\Feature;

use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\TrackingEvent;
use App\Models\User;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesCargoData;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    use RefreshDatabase, CreatesCargoData;

    private User $operator;
    private User $customer;
    private User $otherCustomer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = $this->makeUser(UserRole::OPERATOR, 'operator@test.test');
        $this->customer = $this->makeUser(UserRole::CUSTOMER, 'customer@test.test');
        $this->otherCustomer = $this->makeUser(UserRole::CUSTOMER, 'other@test.test');
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'event_type' => 'STATUS_UPDATE',
            'status' => 'BOOKED',
            'description' => 'Status updated by operator.',
            'occurred_at' => now()->subHours(10)->toDateTimeString(),
        ], $overrides);
    }

    public function test_operator_can_add_valid_event_and_status_changes(): void
    {
        Sanctum::actingAs($this->operator);
        $shipment = $this->makeShipment($this->customer, $this->operator);

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->payload())
            ->assertCreated();

        $this->assertSame(ShipmentStatus::BOOKED, $shipment->fresh()->current_status);
        $this->assertDatabaseCount('tracking_events', 1);
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        Sanctum::actingAs($this->operator);
        $shipment = $this->makeShipment($this->customer, $this->operator);

        // CREATED cannot jump straight to IN_TRANSIT.
        $this->postJson(
            "/api/shipments/{$shipment->id}/tracking",
            $this->payload(['status' => 'IN_TRANSIT'])
        )->assertStatus(422)->assertJsonValidationErrors('status');

        $this->assertSame(ShipmentStatus::CREATED, $shipment->fresh()->current_status);
        $this->assertDatabaseCount('tracking_events', 0);
    }

    public function test_delivered_is_terminal_and_sets_actual_arrival(): void
    {
        Sanctum::actingAs($this->operator);
        $shipment = $this->makeShipment($this->customer, $this->operator);

        $steps = [
            ['BOOKED', 10],
            ['PICKED_UP', 8],
            ['IN_TRANSIT', 6],
            ['DELIVERED', 2],
        ];

        foreach ($steps as [$status, $hoursAgo]) {
            $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->payload([
                'status' => $status,
                'occurred_at' => now()->subHours($hoursAgo)->toDateTimeString(),
            ]))->assertCreated();
        }

        $fresh = $shipment->fresh();
        $this->assertSame(ShipmentStatus::DELIVERED, $fresh->current_status);
        $this->assertNotNull($fresh->actual_arrival);

        // No status change is allowed after DELIVERED.
        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->payload([
            'status' => 'BOOKED',
            'occurred_at' => now()->subHour()->toDateTimeString(),
        ]))->assertStatus(422)->assertJsonValidationErrors('status');
    }

    public function test_event_earlier_than_previous_event_is_rejected(): void
    {
        Sanctum::actingAs($this->operator);
        $shipment = $this->makeShipment($this->customer, $this->operator);

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->payload([
            'occurred_at' => now()->subHours(5)->toDateTimeString(),
        ]))->assertCreated();

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->payload([
            'status' => 'PICKED_UP',
            'occurred_at' => now()->subHours(6)->toDateTimeString(),
        ]))->assertStatus(422)->assertJsonValidationErrors('occurred_at');

        $this->assertDatabaseCount('tracking_events', 1);
    }

    public function test_event_far_in_the_future_is_rejected(): void
    {
        Sanctum::actingAs($this->operator);
        $shipment = $this->makeShipment($this->customer, $this->operator);

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->payload([
            'occurred_at' => now()->addDay()->toDateTimeString(),
        ]))->assertStatus(422)->assertJsonValidationErrors('occurred_at');
    }

    public function test_customer_cannot_add_event_even_to_own_shipment(): void
    {
        Sanctum::actingAs($this->customer);
        $shipment = $this->makeShipment($this->customer, $this->operator);

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->payload())
            ->assertForbidden();

        $this->assertDatabaseCount('tracking_events', 0);
    }

    public function test_customer_cannot_view_tracking_of_another_customers_shipment(): void
    {
        $shipment = $this->makeShipment($this->customer, $this->operator);

        Sanctum::actingAs($this->otherCustomer);

        $response = $this->getJson("/api/shipments/{$shipment->id}/tracking");

        // Hidden as 404 or rejected as 403, but never shown.
        $this->assertContains($response->status(), [403, 404]);
    }

    public function test_customer_can_view_tracking_of_own_shipment(): void
    {
        $shipment = $this->makeShipment($this->customer, $this->operator);

        foreach ([3, 2] as $hoursAgo) {
            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'event_type' => 'STATUS_UPDATE',
                'description' => 'Seed event',
                'occurred_at' => now()->subHours($hoursAgo),
                'is_exception' => false,
                'created_by' => $this->operator->id,
            ]);
        }

        Sanctum::actingAs($this->customer);

        $this->getJson("/api/shipments/{$shipment->id}/tracking")
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_guest_cannot_access_tracking(): void
    {
        $shipment = $this->makeShipment($this->customer, $this->operator);

        $this->getJson("/api/shipments/{$shipment->id}/tracking")->assertUnauthorized();
    }

    public function test_old_events_are_not_changed_when_new_event_is_added(): void
    {
        Sanctum::actingAs($this->operator);
        $shipment = $this->makeShipment($this->customer, $this->operator);

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->payload([
            'description' => 'First event',
            'occurred_at' => now()->subHours(6)->toDateTimeString(),
        ]))->assertCreated();

        $first = TrackingEvent::firstOrFail();

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->payload([
            'status' => 'PICKED_UP',
            'description' => 'Second event',
            'occurred_at' => now()->subHours(4)->toDateTimeString(),
        ]))->assertCreated();

        $this->assertDatabaseCount('tracking_events', 2);
        $this->assertSame('First event', $first->fresh()->description);
    }

    public function test_tracking_event_cannot_be_updated(): void
    {
        $shipment = $this->makeShipment($this->customer, $this->operator);

        $event = TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'event_type' => 'STATUS_UPDATE',
            'description' => 'Original',
            'occurred_at' => now()->subHour(),
            'is_exception' => false,
            'created_by' => $this->operator->id,
        ]);

        $this->expectException(DomainException::class);

        $event->update(['description' => 'Changed']);
    }

    public function test_tracking_event_cannot_be_deleted(): void
    {
        $shipment = $this->makeShipment($this->customer, $this->operator);

        $event = TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'event_type' => 'STATUS_UPDATE',
            'description' => 'Original',
            'occurred_at' => now()->subHour(),
            'is_exception' => false,
            'created_by' => $this->operator->id,
        ]);

        $this->expectException(DomainException::class);

        $event->delete();
    }

    public function test_adding_event_recalculates_delay_from_estimated_arrival(): void
    {
        Sanctum::actingAs($this->operator);

        $expected = now()->addDays(10)->startOfMinute();

        $shipment = $this->makeShipment($this->customer, $this->operator, [
            'expected_arrival' => $expected,
            'estimated_arrival' => $expected->copy()->addHours(30),
        ]);

        $this->postJson("/api/shipments/{$shipment->id}/tracking", $this->payload())
            ->assertCreated();

        $fresh = $shipment->fresh();

        $this->assertTrue($fresh->is_delayed);
        $this->assertSame(Severity::HIGH, $fresh->delay_severity);
        $this->assertEqualsWithDelta(30.0, (float) $fresh->delay_hours, 0.01);
    }
}
