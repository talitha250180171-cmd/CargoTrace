<?php

namespace Tests\Feature;

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DemoDataSeeder::class);
    }

    public function test_seeder_creates_the_expected_dataset(): void
    {
        $this->assertSame(16, Shipment::count());
        $this->assertSame(4, Carrier::count());
        $this->assertSame(9, Location::count());
        $this->assertSame(5, User::count());
    }

    public function test_every_shipment_status_is_represented(): void
    {
        foreach (ShipmentStatus::cases() as $status) {
            $this->assertTrue(
                Shipment::where('current_status', $status->value)->exists(),
                "No demo shipment has status {$status->value}"
            );
        }
    }

    public function test_every_exception_type_and_status_is_represented(): void
    {
        $types = ShipmentException::all()->map(fn ($e) => $e->type->value)->unique()->sort()->values()->all();
        $expectedTypes = collect(ExceptionType::cases())->map(fn ($c) => $c->value)->sort()->values()->all();
        $this->assertSame($expectedTypes, $types);

        $statuses = ShipmentException::all()->map(fn ($e) => $e->status->value)->unique()->sort()->values()->all();
        $expectedStatuses = collect(ExceptionStatus::cases())->map(fn ($c) => $c->value)->sort()->values()->all();
        $this->assertSame($expectedStatuses, $statuses);
    }

    public function test_running_the_seeder_twice_does_not_duplicate_data(): void
    {
        $before = [
            Shipment::count(),
            TrackingEvent::count(),
            ShipmentException::count(),
            User::count(),
            Carrier::count(),
            Location::count(),
        ];

        $this->seed(DemoDataSeeder::class);

        $after = [
            Shipment::count(),
            TrackingEvent::count(),
            ShipmentException::count(),
            User::count(),
            Carrier::count(),
            Location::count(),
        ];

        $this->assertSame($before, $after);
    }

    public function test_timelines_are_chronological_and_match_current_status(): void
    {
        foreach (Shipment::with('trackingEvents')->get() as $shipment) {
            $events = $shipment->trackingEvents->sortBy('id')->values();

            for ($i = 1; $i < $events->count(); $i++) {
                $this->assertTrue(
                    $events[$i - 1]->occurred_at->lte($events[$i]->occurred_at),
                    "Events of {$shipment->shipment_number} are not chronological"
                );
            }

            $lastStatus = $events->whereNotNull('status')->last()?->status;

            $this->assertSame(
                $lastStatus ?? ShipmentStatus::CREATED,
                $shipment->current_status,
                "Status of {$shipment->shipment_number} does not match its last status event"
            );
        }
    }

    public function test_no_tracking_event_is_in_the_future(): void
    {
        $this->assertSame(
            0,
            TrackingEvent::where('occurred_at', '>', now()->addMinutes(5))->count()
        );
    }

    public function test_delivered_shipments_have_an_actual_arrival(): void
    {
        $delivered = Shipment::where('current_status', ShipmentStatus::DELIVERED->value)->get();

        $this->assertGreaterThanOrEqual(3, $delivered->count());

        foreach ($delivered as $shipment) {
            $this->assertNotNull($shipment->actual_arrival);
            $this->assertTrue($shipment->actual_arrival->lte(now()));
        }
    }

    public function test_delay_values_are_calculated_by_the_business_rules(): void
    {
        $onTime = Shipment::where('shipment_number', 'CT-DEMO-0001')->firstOrFail();
        $this->assertFalse($onTime->is_delayed);
        $this->assertNull($onTime->delay_severity);

        $high = Shipment::where('shipment_number', 'CT-DEMO-0002')->firstOrFail();
        $this->assertTrue($high->is_delayed);
        $this->assertSame(Severity::HIGH, $high->delay_severity);
        $this->assertEqualsWithDelta(30.0, (float) $high->delay_hours, 0.01);

        $low = Shipment::where('shipment_number', 'CT-DEMO-0005')->firstOrFail();
        $this->assertTrue($low->is_delayed);
        $this->assertSame(Severity::LOW, $low->delay_severity);
        $this->assertEqualsWithDelta(4.0, (float) $low->delay_hours, 0.01);

        $medium = Shipment::where('shipment_number', 'CT-DEMO-0006')->firstOrFail();
        $this->assertSame(Severity::MEDIUM, $medium->delay_severity);
    }

    public function test_demo_accounts_can_log_in(): void
    {
        foreach (['admin@cargotrace.test', 'operator@cargotrace.test', 'customer@cargotrace.test'] as $email) {
            $this->post('/login', [
                'email' => $email,
                'password' => UserSeeder::DEMO_PASSWORD,
            ]);

            $this->assertAuthenticated();

            auth()->logout();
        }
    }
}
