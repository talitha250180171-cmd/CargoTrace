<?php

namespace Tests\Feature;

use App\Enums\Severity;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCargoData;
use Tests\TestCase;

class ShipmentEtaPageTest extends TestCase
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

    public function test_operator_sees_tracking_form_on_detail_page(): void
    {
        $shipment = $this->makeShipment($this->customer, $this->operator);

        $this->actingAs($this->operator)
            ->get("/shipments/{$shipment->id}")
            ->assertOk()
            ->assertSee('Tambah Tracking Event')
            ->assertSee('ETA');
    }

    public function test_customer_does_not_see_tracking_form_on_own_shipment(): void
    {
        $shipment = $this->makeShipment($this->customer, $this->operator);

        $this->actingAs($this->customer)
            ->get("/shipments/{$shipment->id}")
            ->assertOk()
            ->assertDontSee('Tambah Tracking Event');
    }

    public function test_customer_cannot_open_another_customers_shipment(): void
    {
        $shipment = $this->makeShipment($this->customer, $this->operator);

        $response = $this->actingAs($this->otherCustomer)->get("/shipments/{$shipment->id}");

        $this->assertContains($response->status(), [403, 404]);
    }

    public function test_operator_can_set_estimated_arrival_and_delay_is_calculated(): void
    {
        $expected = now()->addDays(10)->startOfMinute();
        $shipment = $this->makeShipment($this->customer, $this->operator, [
            'expected_arrival' => $expected,
        ]);

        $this->actingAs($this->operator)
            ->patch("/shipments/{$shipment->id}/eta", [
                'estimated_arrival' => $expected->copy()->addHours(30)->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect(route('shipments.show', $shipment->id));

        $fresh = $shipment->fresh();

        $this->assertTrue($fresh->is_delayed);
        $this->assertSame(Severity::HIGH, $fresh->delay_severity);
        $this->assertEqualsWithDelta(30.0, (float) $fresh->delay_hours, 0.01);
    }

    public function test_estimated_arrival_before_departure_is_rejected(): void
    {
        $shipment = $this->makeShipment($this->customer, $this->operator);

        $this->actingAs($this->operator)
            ->patch("/shipments/{$shipment->id}/eta", [
                'estimated_arrival' => now()->subDays(11)->format('Y-m-d\TH:i'),
            ])
            ->assertSessionHasErrors('estimated_arrival');

        $this->assertNull($shipment->fresh()->estimated_arrival);
    }

    public function test_customer_cannot_change_estimated_arrival(): void
    {
        $shipment = $this->makeShipment($this->customer, $this->operator);

        $this->actingAs($this->customer)
            ->patch("/shipments/{$shipment->id}/eta", [
                'estimated_arrival' => now()->addDays(20)->format('Y-m-d\TH:i'),
            ])
            ->assertForbidden();

        $this->assertNull($shipment->fresh()->estimated_arrival);
    }
}
