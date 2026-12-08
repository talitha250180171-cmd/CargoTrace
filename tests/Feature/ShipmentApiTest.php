<?php

namespace Tests\Feature;

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesCargoData;
use Tests\TestCase;

class ShipmentApiTest extends TestCase
{
    use RefreshDatabase, CreatesCargoData;

    private User $admin;
    private User $operator;
    private User $customer;
    private User $otherCustomer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->makeUser(UserRole::ADMIN, 'admin@test.test');
        $this->operator = $this->makeUser(UserRole::OPERATOR, 'operator@test.test');
        $this->customer = $this->makeUser(UserRole::CUSTOMER, 'customer@test.test');
        $this->otherCustomer = $this->makeUser(UserRole::CUSTOMER, 'other@test.test');
    }

    // ----- Create + validation -------------------------------------------

    public function test_operator_can_create_shipment(): void
    {
        Sanctum::actingAs($this->operator);

        $this->postJson('/api/shipments', $this->shipmentPayload($this->customer))
            ->assertCreated();

        $shipment = Shipment::firstOrFail();

        $this->assertSame(ShipmentStatus::CREATED, $shipment->current_status);
        $this->assertNull($shipment->estimated_arrival);
        $this->assertFalse($shipment->is_delayed);
        $this->assertEquals($this->operator->id, $shipment->created_by);
        $this->assertStringStartsWith('CT-', $shipment->shipment_number);
    }

    public function test_client_cannot_force_status_number_or_creator_on_create(): void
    {
        Sanctum::actingAs($this->operator);

        $payload = $this->shipmentPayload($this->customer, [
            'shipment_number' => 'HACKED-001',
            'current_status' => 'DELIVERED',
            'created_by' => $this->customer->id,
        ]);

        $this->postJson('/api/shipments', $payload)->assertCreated();

        $shipment = Shipment::firstOrFail();

        $this->assertNotSame('HACKED-001', $shipment->shipment_number);
        $this->assertSame(ShipmentStatus::CREATED, $shipment->current_status);
        $this->assertEquals($this->operator->id, $shipment->created_by);
    }

    public function test_create_requires_all_mandatory_fields(): void
    {
        Sanctum::actingAs($this->operator);

        $this->postJson('/api/shipments', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'customer_id',
                'carrier_id',
                'origin_id',
                'destination_id',
                'cargo_type',
                'weight_kg',
                'volume_cbm',
                'expected_departure',
                'expected_arrival',
            ]);

        $this->assertDatabaseCount('shipments', 0);
    }

    public function test_destination_must_differ_from_origin(): void
    {
        Sanctum::actingAs($this->operator);

        $payload = $this->shipmentPayload($this->customer);
        $payload['destination_id'] = $payload['origin_id'];

        $this->postJson('/api/shipments', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors('destination_id');
    }

    public function test_expected_arrival_must_be_after_departure(): void
    {
        Sanctum::actingAs($this->operator);

        $payload = $this->shipmentPayload($this->customer, [
            'expected_departure' => now()->addDays(5)->toDateTimeString(),
            'expected_arrival' => now()->addDays(2)->toDateTimeString(),
        ]);

        $this->postJson('/api/shipments', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors('expected_arrival');
    }

    public function test_weight_must_be_positive(): void
    {
        Sanctum::actingAs($this->operator);

        $this->postJson('/api/shipments', $this->shipmentPayload($this->customer, ['weight_kg' => 0]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('weight_kg');
    }

    public function test_shipment_owner_must_have_customer_role(): void
    {
        Sanctum::actingAs($this->operator);

        $this->postJson('/api/shipments', $this->shipmentPayload($this->customer, [
            'customer_id' => $this->operator->id,
        ]))->assertStatus(422)->assertJsonValidationErrors('customer_id');
    }

    public function test_inactive_carrier_is_rejected(): void
    {
        Sanctum::actingAs($this->operator);

        $inactive = Carrier::create([
            'name' => 'Inactive Carrier',
            'code' => 'OFF',
            'contact_email' => 'off@test.test',
            'is_active' => false,
        ]);

        $this->postJson('/api/shipments', $this->shipmentPayload($this->customer, [
            'carrier_id' => $inactive->id,
        ]))->assertStatus(422)->assertJsonValidationErrors('carrier_id');
    }

    public function test_customer_cannot_create_shipment(): void
    {
        Sanctum::actingAs($this->customer);

        $this->postJson('/api/shipments', $this->shipmentPayload($this->customer))
            ->assertForbidden();

        $this->assertDatabaseCount('shipments', 0);
    }

    public function test_guest_cannot_create_or_list_shipments(): void
    {
        $this->postJson('/api/shipments', [])->assertUnauthorized();
        $this->getJson('/api/shipments')->assertUnauthorized();
    }

    // ----- Listing, filters, pagination ------------------------------------

    public function test_customer_list_contains_only_own_shipments(): void
    {
        $mine = $this->makeShipment($this->customer, $this->operator);
        $theirs = $this->makeShipment($this->otherCustomer, $this->operator);

        Sanctum::actingAs($this->customer);

        $this->getJson('/api/shipments')
            ->assertOk()
            ->assertSee($mine->shipment_number)
            ->assertDontSee($theirs->shipment_number);
    }

    public function test_operator_list_contains_all_shipments(): void
    {
        $a = $this->makeShipment($this->customer, $this->operator);
        $b = $this->makeShipment($this->otherCustomer, $this->operator);

        Sanctum::actingAs($this->operator);

        $this->getJson('/api/shipments')
            ->assertOk()
            ->assertSee($a->shipment_number)
            ->assertSee($b->shipment_number);
    }

    public function test_list_can_be_filtered_by_status_on_the_server(): void
    {
        $booked = $this->makeShipment($this->customer, $this->operator, [
            'current_status' => ShipmentStatus::BOOKED,
        ]);
        $created = $this->makeShipment($this->customer, $this->operator);

        Sanctum::actingAs($this->operator);

        $this->getJson('/api/shipments?status=BOOKED')
            ->assertOk()
            ->assertSee($booked->shipment_number)
            ->assertDontSee($created->shipment_number);
    }

    public function test_list_can_be_searched_by_shipment_number(): void
    {
        $target = $this->makeShipment($this->customer, $this->operator);
        $other = $this->makeShipment($this->customer, $this->operator);

        Sanctum::actingAs($this->operator);

        $this->getJson('/api/shipments?search=' . $target->shipment_number)
            ->assertOk()
            ->assertSee($target->shipment_number)
            ->assertDontSee($other->shipment_number);
    }

    public function test_list_is_paginated_on_the_server(): void
    {
        foreach (range(1, 3) as $i) {
            $this->makeShipment($this->customer, $this->operator);
        }

        Sanctum::actingAs($this->operator);

        $this->getJson('/api/shipments?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.per_page', 2);
    }

    // ----- Show -------------------------------------------------------------

    public function test_customer_can_view_own_shipment(): void
    {
        $shipment = $this->makeShipment($this->customer, $this->operator);

        Sanctum::actingAs($this->customer);

        $this->getJson("/api/shipments/{$shipment->id}")->assertOk();
    }

    public function test_customer_cannot_view_another_customers_shipment(): void
    {
        $shipment = $this->makeShipment($this->customer, $this->operator);

        Sanctum::actingAs($this->otherCustomer);

        $this->getJson("/api/shipments/{$shipment->id}")->assertNotFound();
    }

    public function test_unknown_shipment_returns_404(): void
    {
        Sanctum::actingAs($this->admin);

        $this->getJson('/api/shipments/999999')->assertNotFound();
    }

    public function test_shipment_detail_resource_exposes_delay_threshold_reason_and_exceptions(): void
    {
        $expectedArrival = now()->addDays(10)->startOfMinute();
        $estimatedArrival = $expectedArrival->copy()->addHours(14);

        $shipment = $this->makeShipment($this->customer, $this->operator, [
            'expected_arrival' => $expectedArrival,
            'estimated_arrival' => $estimatedArrival,
            'is_delayed' => true,
            'delay_hours' => 14.00,
            'delay_severity' => Severity::MEDIUM,
        ]);

        $exception = ShipmentException::create([
            'shipment_id' => $shipment->id,
            'type' => ExceptionType::CUSTOMS_HOLD,
            'severity' => Severity::HIGH,
            'status' => ExceptionStatus::OPEN,
            'description' => 'Customs inspection required.',
            'detected_at' => now()->subHour(),
            'created_by' => $this->operator->id,
        ]);

        config()->set('cargotrace.scenario.delay_threshold_hours', 12);

        Sanctum::actingAs($this->customer);

        $this->getJson("/api/shipments/{$shipment->id}")
            ->assertOk()
            ->assertJsonPath('data.delay_threshold_hours', 12)
            ->assertJsonPath('data.delay_reason', 'Arrival (estimated arrival) is 14.00 hours later than expected arrival.')
            ->assertJsonCount(1, 'data.exceptions')
            ->assertJsonPath('data.exceptions.0.id', $exception->id)
            ->assertJsonPath('data.exceptions.0.type', 'CUSTOMS_HOLD')
            ->assertJsonPath('data.exceptions.0.status', 'OPEN');
    }

    // ----- Update -----------------------------------------------------------

    public function test_operator_can_update_shipment(): void
    {
        $shipment = $this->makeShipment($this->customer, $this->operator);

        Sanctum::actingAs($this->operator);

        $payload = $this->shipmentPayload($this->customer, ['cargo_type' => 'Medical Supplies']);

        $this->putJson("/api/shipments/{$shipment->id}", $payload)->assertOk();

        $this->assertSame('Medical Supplies', $shipment->fresh()->cargo_type);
    }

    public function test_update_cannot_change_status_or_arrival_directly(): void
    {
        $shipment = $this->makeShipment($this->customer, $this->operator);

        Sanctum::actingAs($this->operator);

        $payload = $this->shipmentPayload($this->customer, [
            'current_status' => 'DELIVERED',
            'actual_arrival' => now()->toDateTimeString(),
        ]);

        $this->putJson("/api/shipments/{$shipment->id}", $payload)->assertOk();

        $fresh = $shipment->fresh();
        $this->assertSame(ShipmentStatus::CREATED, $fresh->current_status);
        $this->assertNull($fresh->actual_arrival);
    }

    public function test_customer_cannot_update_shipment(): void
    {
        $shipment = $this->makeShipment($this->customer, $this->operator);

        Sanctum::actingAs($this->customer);

        $payload = $this->shipmentPayload($this->customer, ['cargo_type' => 'Changed']);

        $this->putJson("/api/shipments/{$shipment->id}", $payload)->assertForbidden();

        $this->assertSame('Electronics', $shipment->fresh()->cargo_type);
    }

    public function test_partial_patch_cannot_set_destination_equal_to_existing_origin(): void
    {
        $shipment = $this->makeShipment($this->customer, $this->operator);
        $originalDestinationId = $shipment->destination_id;

        Sanctum::actingAs($this->operator);

        $this->patchJson("/api/shipments/{$shipment->id}", [
            'destination_id' => $shipment->origin_id,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('destination_id');

        $this->assertSame($originalDestinationId, $shipment->fresh()->destination_id);
    }

    public function test_partial_patch_cannot_set_origin_equal_to_existing_destination(): void
    {
        $shipment = $this->makeShipment($this->customer, $this->operator);
        $originalOriginId = $shipment->origin_id;

        Sanctum::actingAs($this->operator);

        $this->patchJson("/api/shipments/{$shipment->id}", [
            'origin_id' => $shipment->destination_id,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('origin_id');

        $this->assertSame($originalOriginId, $shipment->fresh()->origin_id);
    }

    public function test_partial_patch_allows_updating_route_to_two_distinct_locations(): void
    {
        $shipment = $this->makeShipment($this->customer, $this->operator);
        $newPort = Location::create([
            'name' => 'Port of Hamburg',
            'city' => 'Hamburg',
            'country' => 'Germany',
            'latitude' => 53.5461,
            'longitude' => 9.9661,
        ]);

        Sanctum::actingAs($this->operator);

        $this->patchJson("/api/shipments/{$shipment->id}", [
            'origin_id' => $shipment->destination_id,
            'destination_id' => $newPort->id,
        ])->assertOk();

        $fresh = $shipment->fresh();
        $this->assertSame($shipment->destination_id, $fresh->origin_id);
        $this->assertSame($newPort->id, $fresh->destination_id);
    }

    // ----- Delete -----------------------------------------------------------

    public function test_operator_cannot_delete_shipment(): void
    {
        $shipment = $this->makeShipment($this->customer, $this->operator);

        Sanctum::actingAs($this->operator);

        $this->deleteJson("/api/shipments/{$shipment->id}")->assertForbidden();

        $this->assertDatabaseHas('shipments', ['id' => $shipment->id]);
    }

    public function test_admin_can_delete_shipment_without_history(): void
    {
        $shipment = $this->makeShipment($this->customer, $this->operator);

        Sanctum::actingAs($this->admin);

        $this->deleteJson("/api/shipments/{$shipment->id}")->assertOk();

        $this->assertDatabaseMissing('shipments', ['id' => $shipment->id]);
    }

    public function test_admin_cannot_delete_shipment_that_has_tracking_history(): void
    {
        $shipment = $this->makeShipment($this->customer, $this->operator);

        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'event_type' => 'STATUS_UPDATE',
            'description' => 'History record',
            'occurred_at' => now()->subHour(),
            'is_exception' => false,
            'created_by' => $this->operator->id,
        ]);

        Sanctum::actingAs($this->admin);

        $this->deleteJson("/api/shipments/{$shipment->id}")->assertStatus(422);

        $this->assertDatabaseHas('shipments', ['id' => $shipment->id]);
    }
}
