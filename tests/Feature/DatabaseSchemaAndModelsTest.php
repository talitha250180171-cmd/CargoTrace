<?php

namespace Tests\Feature;

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\ShipmentItem;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSchemaAndModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_required_tables_and_columns_exist(): void
    {
        foreach ([
            'users',
            'personal_access_tokens',
            'carriers',
            'locations',
            'shipments',
            'shipment_items',
            'tracking_events',
            'shipment_exceptions',
            'notifications',
            'audit_logs',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table: {$table}");
        }

        $this->assertTrue(Schema::hasColumn('users', 'role'));
        $this->assertTrue(Schema::hasColumns('shipments', [
            'shipment_number',
            'customer_id',
            'carrier_id',
            'origin_id',
            'destination_id',
            'current_status',
            'is_delayed',
            'delay_hours',
            'delay_severity',
            'created_by',
        ]));
    }

    public function test_models_fillable_casts_and_relationships_work(): void
    {
        $admin = User::factory()->admin()->create();
        $operator = User::factory()->operator()->create();
        $customer = User::factory()->create();

        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($operator->isOperator());
        $this->assertTrue($customer->isCustomer());
        $this->assertTrue($operator->hasRole(UserRole::ADMIN, UserRole::OPERATOR));

        $carrier = Carrier::create([
            'name' => 'Maersk Line',
            'code' => 'MAEU',
            'contact_email' => 'ops@maersk.test',
            'is_active' => true,
        ]);

        $origin = Location::create([
            'name' => 'Port of Singapore',
            'city' => 'Singapore',
            'country' => 'Singapore',
            'latitude' => 1.2644000,
            'longitude' => 103.8220000,
        ]);

        $destination = Location::create([
            'name' => 'Port of Rotterdam',
            'city' => 'Rotterdam',
            'country' => 'Netherlands',
            'latitude' => 51.9244000,
            'longitude' => 4.4777000,
        ]);

        $shipment = Shipment::create([
            'shipment_number' => 'CT-2026-0001',
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_id' => $origin->id,
            'destination_id' => $destination->id,
            'cargo_type' => 'Electronics',
            'weight_kg' => 1250.50,
            'volume_cbm' => 18.25,
            'expected_departure' => now()->subDays(5),
            'expected_arrival' => now()->addDays(10),
            'estimated_arrival' => now()->addDays(10),
            'current_status' => ShipmentStatus::IN_TRANSIT,
            'is_delayed' => false,
            'created_by' => $operator->id,
        ]);

        $item = ShipmentItem::create([
            'shipment_id' => $shipment->id,
            'description' => 'Industrial Routers',
            'quantity' => 40,
            'weight_kg' => 1250.50,
        ]);

        // Create events out of order to verify chronological relation ordering
        $laterEvent = TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'event_type' => 'STATUS_UPDATE',
            'status' => ShipmentStatus::IN_TRANSIT,
            'location_id' => $origin->id,
            'latitude' => 1.2644000,
            'longitude' => 103.8220000,
            'description' => 'Vessel departed origin port',
            'occurred_at' => now()->subDays(3),
            'is_exception' => false,
            'created_by' => $operator->id,
        ]);

        $earlierEvent = TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'event_type' => 'STATUS_UPDATE',
            'status' => ShipmentStatus::BOOKED,
            'location_id' => $origin->id,
            'latitude' => 1.2644000,
            'longitude' => 103.8220000,
            'description' => 'Booking confirmed',
            'occurred_at' => now()->subDays(4),
            'is_exception' => false,
            'created_by' => $operator->id,
        ]);

        $exception = ShipmentException::create([
            'shipment_id' => $shipment->id,
            'type' => ExceptionType::CUSTOMS_HOLD,
            'severity' => Severity::MEDIUM,
            'status' => ExceptionStatus::OPEN,
            'description' => 'Pending customs clearance inspection',
            'detected_at' => now()->subDay(),
            'created_by' => $operator->id,
        ]);

        $notification = Notification::create([
            'user_id' => $customer->id,
            'shipment_id' => $shipment->id,
            'type' => 'EXCEPTION_CREATED',
            'message' => 'Customs hold reported on CT-2026-0001',
        ]);

        $auditLog = AuditLog::create([
            'user_id' => $operator->id,
            'action' => 'shipment.created',
            'entity_type' => Shipment::class,
            'entity_id' => $shipment->id,
            'new_values' => ['shipment_number' => 'CT-2026-0001'],
            'ip_address' => '127.0.0.1',
        ]);

        $this->assertTrue($shipment->customer->is($customer));
        $this->assertTrue($shipment->creator->is($operator));
        $this->assertTrue($shipment->carrier->is($carrier));
        $this->assertTrue($shipment->origin->is($origin));
        $this->assertTrue($shipment->destination->is($destination));
        $this->assertCount(1, $shipment->items);
        $this->assertTrue($shipment->items->first()->is($item));
        $this->assertCount(2, $shipment->trackingEvents);
        $this->assertTrue($shipment->trackingEvents->first()->is($earlierEvent));
        $this->assertTrue($shipment->trackingEvents->last()->is($laterEvent));
        $this->assertCount(1, $shipment->exceptions);
        $this->assertTrue($shipment->exceptions->first()->is($exception));
        $this->assertCount(1, $customer->notifications);
        $this->assertTrue($customer->notifications->first()->is($notification));
        $this->assertCount(1, $operator->auditLogs);
        $this->assertTrue($operator->auditLogs->first()->is($auditLog));
    }

    public function test_shipment_deletion_is_blocked_when_historical_tracking_events_exist(): void
    {
        $operator = User::factory()->operator()->create();
        $customer = User::factory()->create();
        $carrier = Carrier::create(['name' => 'ONE', 'code' => 'ONEY', 'contact_email' => 'ops@one.test']);
        $origin = Location::create(['name' => 'Jakarta', 'city' => 'Jakarta', 'country' => 'Indonesia', 'latitude' => -6.1000, 'longitude' => 106.8800]);
        $dest = Location::create(['name' => 'Hamburg', 'city' => 'Hamburg', 'country' => 'Germany', 'latitude' => 53.5400, 'longitude' => 9.9800]);

        $shipment = Shipment::create([
            'shipment_number' => 'CT-2026-0002',
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_id' => $origin->id,
            'destination_id' => $dest->id,
            'cargo_type' => 'Textiles',
            'weight_kg' => 500,
            'volume_cbm' => 8,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(14),
            'current_status' => ShipmentStatus::CREATED,
            'created_by' => $operator->id,
        ]);

        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'event_type' => 'CREATED',
            'status' => ShipmentStatus::CREATED,
            'description' => 'Shipment registered',
            'occurred_at' => now(),
            'created_by' => $operator->id,
        ]);

        $this->expectException(QueryException::class);

        try {
            $shipment->delete();
        } finally {
            $this->assertDatabaseHas('shipments', ['id' => $shipment->id]);
            $this->assertDatabaseCount('tracking_events', 1);
        }
    }

    public function test_shipment_deletion_is_blocked_when_historical_exceptions_exist(): void
    {
        $operator = User::factory()->operator()->create();
        $customer = User::factory()->create();
        $carrier = Carrier::create(['name' => 'CMA CGM', 'code' => 'CMDU', 'contact_email' => 'ops@cma.test']);
        $origin = Location::create(['name' => 'Surabaya', 'city' => 'Surabaya', 'country' => 'Indonesia', 'latitude' => -7.2000, 'longitude' => 112.7300]);
        $dest = Location::create(['name' => 'Antwerp', 'city' => 'Antwerp', 'country' => 'Belgium', 'latitude' => 51.2300, 'longitude' => 4.4000]);

        $shipment = Shipment::create([
            'shipment_number' => 'CT-2026-0003',
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_id' => $origin->id,
            'destination_id' => $dest->id,
            'cargo_type' => 'Machinery',
            'weight_kg' => 2000,
            'volume_cbm' => 25,
            'expected_departure' => now(),
            'expected_arrival' => now()->addDays(20),
            'current_status' => ShipmentStatus::BOOKED,
            'created_by' => $operator->id,
        ]);

        ShipmentException::create([
            'shipment_id' => $shipment->id,
            'type' => ExceptionType::DOCUMENTATION_ISSUE,
            'severity' => Severity::LOW,
            'status' => ExceptionStatus::OPEN,
            'description' => 'Missing bill of lading signature',
            'detected_at' => now(),
            'created_by' => $operator->id,
        ]);

        $this->expectException(QueryException::class);

        try {
            $shipment->delete();
        } finally {
            $this->assertDatabaseHas('shipments', ['id' => $shipment->id]);
            $this->assertDatabaseCount('shipment_exceptions', 1);
        }
    }
}
