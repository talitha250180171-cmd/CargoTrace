<?php

namespace Tests\Feature;

use App\Enums\ExceptionStatus;
use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_populates_complete_demo_dataset_in_non_production(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(5, User::count());
        $this->assertSame(4, Carrier::count());
        $this->assertSame(9, Location::count());
        $this->assertSame(16, Shipment::count());
        $this->assertGreaterThan(0, TrackingEvent::count());
        $this->assertGreaterThan(0, ShipmentException::count());
        $this->assertGreaterThan(0, Notification::count());
        $this->assertGreaterThan(0, AuditLog::count());

        $admin = User::where('email', 'admin@cargotrace.test')->firstOrFail();
        $operator = User::where('email', 'operator@cargotrace.test')->firstOrFail();
        $customer = User::where('email', 'customer@cargotrace.test')->firstOrFail();

        $this->assertSame(UserRole::ADMIN, $admin->role);
        $this->assertSame(UserRole::OPERATOR, $operator->role);
        $this->assertSame(UserRole::CUSTOMER, $customer->role);
        $this->assertTrue(Hash::check(UserSeeder::DEMO_PASSWORD, $admin->password));

        $this->assertTrue(Shipment::where('current_status', ShipmentStatus::IN_TRANSIT->value)->exists());
        $this->assertTrue(ShipmentException::where('status', ExceptionStatus::RESOLVED->value)->exists());
    }

    public function test_running_database_seeder_repeatedly_does_not_duplicate_records(): void
    {
        $this->seed(DatabaseSeeder::class);

        $before = [
            User::count(),
            Carrier::count(),
            Location::count(),
            Shipment::count(),
            TrackingEvent::count(),
            ShipmentException::count(),
            Notification::count(),
            AuditLog::count(),
        ];

        $this->seed(DatabaseSeeder::class);

        $after = [
            User::count(),
            Carrier::count(),
            Location::count(),
            Shipment::count(),
            TrackingEvent::count(),
            ShipmentException::count(),
            Notification::count(),
            AuditLog::count(),
        ];

        $this->assertSame($before, $after);
    }

    public function test_database_seeder_skips_in_production_environment(): void
    {
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            (new DatabaseSeeder())->run();
        } finally {
            $this->app['env'] = $originalEnv;
        }

        $this->assertSame(0, User::count());
        $this->assertSame(0, Carrier::count());
        $this->assertSame(0, Location::count());
        $this->assertSame(0, Shipment::count());
        $this->assertSame(0, TrackingEvent::count());
        $this->assertSame(0, ShipmentException::count());
    }
}
