<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCargoData;
use Tests\TestCase;

class ShipmentWebTest extends TestCase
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

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/shipments')->assertRedirect(route('login'));
    }

    public function test_operator_can_create_shipment_through_web_form(): void
    {
        $this->actingAs($this->operator)
            ->post('/shipments', $this->shipmentPayload($this->customer))
            ->assertStatus(302);

        $this->assertDatabaseCount('shipments', 1);
    }

    public function test_invalid_web_form_is_rejected_with_errors(): void
    {
        $this->actingAs($this->operator)
            ->post('/shipments', [])
            ->assertSessionHasErrors(['customer_id', 'carrier_id', 'cargo_type']);

        $this->assertDatabaseCount('shipments', 0);
    }

    public function test_customer_cannot_open_create_form_or_submit_it(): void
    {
        $this->actingAs($this->customer)->get('/shipments/create')->assertForbidden();

        $this->actingAs($this->customer)
            ->post('/shipments', $this->shipmentPayload($this->customer))
            ->assertForbidden();

        $this->assertDatabaseCount('shipments', 0);
    }

    public function test_customer_web_list_shows_only_own_shipments(): void
    {
        $mine = $this->makeShipment($this->customer, $this->operator);
        $theirs = $this->makeShipment($this->otherCustomer, $this->operator);

        $this->actingAs($this->customer)
            ->get('/shipments')
            ->assertOk()
            ->assertSee($mine->shipment_number)
            ->assertDontSee($theirs->shipment_number);
    }

    public function test_only_admin_can_delete_shipment_from_web(): void
    {
        $shipment = $this->makeShipment($this->customer, $this->operator);

        $this->actingAs($this->operator)
            ->delete("/shipments/{$shipment->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('shipments', ['id' => $shipment->id]);

        $this->actingAs($this->admin)
            ->delete("/shipments/{$shipment->id}")
            ->assertRedirect(route('shipments.index'));

        $this->assertDatabaseMissing('shipments', ['id' => $shipment->id]);
    }
}
