<?php

namespace Tests\Concerns;

use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Helpers that build test data without model factories
 * (only UserFactory exists in this project).
 */
trait CreatesCargoData
{
    protected function makeUser(UserRole $role, string $email): User
    {
        return User::create([
            'name' => ucfirst($role->value) . ' Test',
            'email' => $email,
            'role' => $role,
            'password' => Hash::make('password123'),
        ]);
    }

    protected function makeCarrier(): Carrier
    {
        return Carrier::firstOrCreate(
            ['code' => 'TST'],
            ['name' => 'Test Carrier', 'contact_email' => 'ops@test.test', 'is_active' => true]
        );
    }

    /**
     * @return array{0: Location, 1: Location} origin and destination
     */
    protected function makeLocations(): array
    {
        $origin = Location::firstOrCreate(
            ['name' => 'Test Origin'],
            ['city' => 'Singapore', 'country' => 'Singapore', 'latitude' => 1.2644, 'longitude' => 103.8222]
        );

        $destination = Location::firstOrCreate(
            ['name' => 'Test Destination'],
            ['city' => 'Rotterdam', 'country' => 'Netherlands', 'latitude' => 51.9244, 'longitude' => 4.4777]
        );

        return [$origin, $destination];
    }

    protected function makeShipment(User $customer, User $creator, array $overrides = []): Shipment
    {
        $carrier = $this->makeCarrier();
        [$origin, $destination] = $this->makeLocations();

        return Shipment::create(array_merge([
            'shipment_number' => 'CT-TEST-' . Str::upper(Str::random(8)),
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_id' => $origin->id,
            'destination_id' => $destination->id,
            'cargo_type' => 'Electronics',
            'weight_kg' => 1000,
            'volume_cbm' => 10,
            'expected_departure' => now()->subDays(10)->startOfMinute(),
            'expected_arrival' => now()->addDays(10)->startOfMinute(),
            'current_status' => ShipmentStatus::CREATED,
            'created_by' => $creator->id,
        ], $overrides));
    }

    /**
     * A valid request body for creating or updating a shipment.
     */
    protected function shipmentPayload(User $customer, array $overrides = []): array
    {
        $carrier = $this->makeCarrier();
        [$origin, $destination] = $this->makeLocations();

        return array_merge([
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_id' => $origin->id,
            'destination_id' => $destination->id,
            'cargo_type' => 'Electronics',
            'weight_kg' => 1200.5,
            'volume_cbm' => 8.25,
            'expected_departure' => now()->addDay()->startOfMinute()->toDateTimeString(),
            'expected_arrival' => now()->addDays(15)->startOfMinute()->toDateTimeString(),
        ], $overrides);
    }
}
