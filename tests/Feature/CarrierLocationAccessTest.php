<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesCargoData;
use Tests\TestCase;

class CarrierLocationAccessTest extends TestCase
{
    use RefreshDatabase, CreatesCargoData;

    private User $admin;
    private User $operator;
    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->makeUser(UserRole::ADMIN, 'admin@test.test');
        $this->operator = $this->makeUser(UserRole::OPERATOR, 'operator@test.test');
        $this->customer = $this->makeUser(UserRole::CUSTOMER, 'customer@test.test');
    }

    private function carrierPayload(): array
    {
        return [
            'name' => 'Demo Carrier',
            'code' => 'DEMO',
            'contact_email' => 'ops@demo-carrier.test',
            'is_active' => 1,
        ];
    }

    private function locationPayload(): array
    {
        return [
            'name' => 'Demo Port',
            'city' => 'Jakarta',
            'country' => 'Indonesia',
            'latitude' => -6.1027,
            'longitude' => 106.8806,
        ];
    }

    // ----- Web --------------------------------------------------------------

    public function test_admin_can_create_carrier_on_web(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/carriers', $this->carrierPayload())
            ->assertRedirect(route('carriers.index'));

        $this->assertDatabaseHas('carriers', ['code' => 'DEMO']);
    }

    public function test_operator_can_view_carriers_but_cannot_manage_them(): void
    {
        $this->actingAs($this->operator)->get('/carriers')->assertOk();

        $this->actingAs($this->operator)->get('/admin/carriers/create')->assertForbidden();
        $this->actingAs($this->operator)
            ->post('/admin/carriers', $this->carrierPayload())
            ->assertForbidden();

        $this->assertDatabaseCount('carriers', 0);
    }

    public function test_customer_cannot_see_carriers_or_locations_pages(): void
    {
        $this->actingAs($this->customer)->get('/carriers')->assertForbidden();
        $this->actingAs($this->customer)->get('/locations')->assertForbidden();
    }

    public function test_admin_can_create_location_on_web(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/locations', $this->locationPayload())
            ->assertRedirect(route('locations.index'));

        $this->assertDatabaseHas('locations', ['name' => 'Demo Port']);
    }

    public function test_operator_cannot_manage_locations(): void
    {
        $this->actingAs($this->operator)->get('/locations')->assertOk();

        $this->actingAs($this->operator)->get('/admin/locations/create')->assertForbidden();
        $this->actingAs($this->operator)
            ->post('/admin/locations', $this->locationPayload())
            ->assertForbidden();

        $this->assertDatabaseCount('locations', 0);
    }

    // ----- API --------------------------------------------------------------

    public function test_admin_can_create_carrier_and_location_through_api(): void
    {
        Sanctum::actingAs($this->admin);

        $this->postJson('/api/carriers', $this->carrierPayload())->assertSuccessful();
        $this->postJson('/api/locations', $this->locationPayload())->assertSuccessful();

        $this->assertDatabaseHas('carriers', ['code' => 'DEMO']);
        $this->assertDatabaseHas('locations', ['name' => 'Demo Port']);
    }

    public function test_non_admin_cannot_create_carrier_or_location_through_api(): void
    {
        foreach ([$this->operator, $this->customer] as $user) {
            Sanctum::actingAs($user);

            $this->postJson('/api/carriers', $this->carrierPayload())->assertForbidden();
            $this->postJson('/api/locations', $this->locationPayload())->assertForbidden();
        }

        $this->assertDatabaseCount('carriers', 0);
        $this->assertDatabaseCount('locations', 0);
    }

    public function test_guest_cannot_use_carrier_or_location_api(): void
    {
        $this->getJson('/api/carriers')->assertUnauthorized();
        $this->postJson('/api/locations', $this->locationPayload())->assertUnauthorized();
    }
}
