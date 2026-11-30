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

    protected function makeShipment(User $customer, User $creator, array $overrides = []): Shipment
    {
        $carrier = Carrier::firstOrCreate(
            ['code' => 'TST'],
            ['name' => 'Test Carrier', 'contact_email' => 'ops@test.test', 'is_active' => true]
        );

        $origin = Location::firstOrCreate(
            ['name' => 'Test Origin'],
            ['city' => 'Singapore', 'country' => 'Singapore', 'latitude' => 1.2644, 'longitude' => 103.8222]
        );

        $destination = Location::firstOrCreate(
            ['name' => 'Test Destination'],
            ['city' => 'Rotterdam', 'country' => 'Netherlands', 'latitude' => 51.9244, 'longitude' => 4.4777]
        );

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
}
