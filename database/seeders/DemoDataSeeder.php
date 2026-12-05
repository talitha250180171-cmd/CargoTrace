<?php

namespace Database\Seeders;

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ExceptionService;
use App\Services\TrackingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Demo dataset for CargoTrace (scenario: Southeast Asia -> Europe).
 *
 * All data is SYNTHETIC. Carriers are fictional, ports and coordinates are
 * real, and the routing is simplified (Colombo and Port Said are used as
 * transshipment points for every voyage).
 *
 * Unlike DatabaseSeeder/UserSeeder this seeder is allowed in production so the
 * deployed demo has accounts and data. Run it explicitly:
 *
 *   php artisan db:seed --class=DemoDataSeeder --force
 *
 * It is idempotent: records are keyed by email / code / shipment number and
 * existing ones are skipped, so running it twice does not duplicate anything.
 *
 * Tracking events and exceptions are created through TrackingService and
 * ExceptionService, so every status transition, delay value, audit log and
 * notification follows the real business rules.
 */
class DemoDataSeeder extends Seeder
{
    /** Planned voyage length in hours (28 days). */
    private const VOYAGE_HOURS = 672;

    /** Default hours after departure at which the cargo is delivered on time (27.5 days). */
    private const DEFAULT_DELIVERED_OFFSET = 660;

    public function run(): void
    {
        $users = $this->seedUsers();
        $carriers = $this->seedCarriers();
        $locations = $this->seedLocations();

        $tracking = app(TrackingService::class);
        $exceptions = app(ExceptionService::class);

        foreach ($this->blueprints() as $blueprint) {
            $this->seedShipment($blueprint, $users, $carriers, $locations, $tracking, $exceptions);
        }
    }

    // ----- Reference data ---------------------------------------------------

    /**
     * @return array<string, User> keyed by email
     */
    private function seedUsers(): array
    {
        $accounts = [
            ['CargoTrace Demo Admin', 'admin@cargotrace.test', UserRole::ADMIN],
            ['CargoTrace Demo Operator', 'operator@cargotrace.test', UserRole::OPERATOR],
            ['CargoTrace Demo Customer', 'customer@cargotrace.test', UserRole::CUSTOMER],
            ['Borneo Electronics Ltd', 'customer2@cargotrace.test', UserRole::CUSTOMER],
            ['Alpine Retail GmbH', 'customer3@cargotrace.test', UserRole::CUSTOMER],
        ];

        $users = [];

        foreach ($accounts as [$name, $email, $role]) {
            $users[$email] = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'role' => $role,
                    'password' => Hash::make(UserSeeder::DEMO_PASSWORD),
                    'email_verified_at' => now(),
                ]
            );
        }

        return $users;
    }

    /**
     * @return array<string, Carrier> keyed by code
     */
    private function seedCarriers(): array
    {
        $carriers = [
            ['NOL', 'Nusantara Ocean Lines', 'ops@nusantara-ocean.demo.test'],
            ['SFC', 'Strait Freight Co.', 'ops@strait-freight.demo.test'],
            ['AUM', 'Aurora Maritime', 'ops@aurora-maritime.demo.test'],
            ['HCL', 'Horizon Cargo Lines', 'ops@horizon-cargo.demo.test'],
        ];

        $result = [];

        foreach ($carriers as [$code, $name, $email]) {
            $result[$code] = Carrier::firstOrCreate(
                ['code' => $code],
                ['name' => $name, 'contact_email' => $email, 'is_active' => true]
            );
        }

        return $result;
    }

    /**
     * @return array<string, Location> keyed by short code
     */
    private function seedLocations(): array
    {
        $locations = [
            ['SIN', 'Port of Singapore', 'Singapore', 'Singapore', 1.2644, 103.8222],
            ['JKT', 'Tanjung Priok Port', 'Jakarta', 'Indonesia', -6.1027, 106.8806],
            ['PKG', 'Port Klang', 'Klang', 'Malaysia', 3.0000, 101.3900],
            ['LCH', 'Laem Chabang Port', 'Chonburi', 'Thailand', 13.0827, 100.8830],
            ['CMB', 'Port of Colombo', 'Colombo', 'Sri Lanka', 6.9497, 79.8428],
            ['PSD', 'Port Said', 'Port Said', 'Egypt', 31.2653, 32.3019],
            ['RTM', 'Port of Rotterdam', 'Rotterdam', 'Netherlands', 51.9244, 4.4777],
            ['HAM', 'Port of Hamburg', 'Hamburg', 'Germany', 53.5461, 9.9661],
            ['ANR', 'Port of Antwerp', 'Antwerp', 'Belgium', 51.2600, 4.3900],
        ];

        $result = [];

        foreach ($locations as [$code, $name, $city, $country, $lat, $lng]) {
            $result[$code] = Location::firstOrCreate(
                ['name' => $name],
                ['city' => $city, 'country' => $country, 'latitude' => $lat, 'longitude' => $lng]
            );
        }

        return $result;
    }

    // ----- Shipments --------------------------------------------------------

    /**
     * hours_since_departure drives the whole timeline and final status:
     *   >= delivered offset -> DELIVERED       0..delivered -> IN_TRANSIT
     *   -24..0 -> PICKED_UP    -60..-24 -> BOOKED    below -60 -> CREATED
     *
     * delay_hours is added to the planned arrival to produce the estimated
     * arrival (EtaService then derives severity). Delivered shipments use the
     * delivered_offset instead: 660 is on time, 702 is 30 hours late.
     *
     * Exception offsets are hours after departure and must fall inside the
     * part of the voyage that has already happened.
     */
    private function blueprints(): array
    {
        $c1 = 'customer@cargotrace.test';
        $c2 = 'customer2@cargotrace.test';
        $c3 = 'customer3@cargotrace.test';

        return [
            // Delivered on time
            [
                'number' => 'CT-DEMO-0001', 'customer' => $c1, 'carrier' => 'NOL',
                'origin' => 'SIN', 'destination' => 'RTM',
                'cargo' => 'Consumer electronics', 'weight' => 18500, 'volume' => 62,
                'hours_since_departure' => 960,
            ],
            // Delivered 30 hours late (HIGH), damaged cargo claim resolved
            [
                'number' => 'CT-DEMO-0002', 'customer' => $c2, 'carrier' => 'SFC',
                'origin' => 'JKT', 'destination' => 'HAM',
                'cargo' => 'Textiles and garments', 'weight' => 21300, 'volume' => 70,
                'hours_since_departure' => 1000, 'delivered_offset' => 702,
                'exceptions' => [[
                    'type' => 'DAMAGED', 'severity' => 'LOW', 'offset' => 696, 'location' => 'destination',
                    'description' => 'Two pallets showed water damage on discharge; claim opened with the carrier.',
                    'final' => 'RESOLVED',
                ]],
            ],
            // Delivered 10 hours late (MEDIUM), documentation fixed before departure
            [
                'number' => 'CT-DEMO-0003', 'customer' => $c3, 'carrier' => 'AUM',
                'origin' => 'PKG', 'destination' => 'RTM',
                'cargo' => 'Industrial machinery parts', 'weight' => 9800, 'volume' => 41,
                'hours_since_departure' => 800, 'delivered_offset' => 682,
                'exceptions' => [[
                    'type' => 'DOCUMENTATION_ISSUE', 'severity' => 'LOW', 'offset' => -10, 'location' => 'origin',
                    'description' => 'Commercial invoice contained a wrong HS code and was corrected before departure.',
                    'final' => 'RESOLVED',
                ]],
            ],
            // In transit, on schedule
            [
                'number' => 'CT-DEMO-0004', 'customer' => $c1, 'carrier' => 'NOL',
                'origin' => 'SIN', 'destination' => 'ANR',
                'cargo' => 'Household appliances', 'weight' => 12400, 'volume' => 55,
                'hours_since_departure' => 336, 'delay_hours' => 0,
            ],
            // In transit, 4 hours late (LOW)
            [
                'number' => 'CT-DEMO-0005', 'customer' => $c2, 'carrier' => 'HCL',
                'origin' => 'LCH', 'destination' => 'RTM',
                'cargo' => 'Furniture', 'weight' => 15600, 'volume' => 68,
                'hours_since_departure' => 240, 'delay_hours' => 4,
            ],
            // In transit, 14 hours late (MEDIUM), weather delay still open
            [
                'number' => 'CT-DEMO-0006', 'customer' => $c3, 'carrier' => 'SFC',
                'origin' => 'SIN', 'destination' => 'HAM',
                'cargo' => 'Semiconductor equipment', 'weight' => 6400, 'volume' => 28,
                'hours_since_departure' => 200, 'delay_hours' => 14,
                'exceptions' => [[
                    'type' => 'WEATHER_DELAY', 'severity' => 'MEDIUM', 'offset' => 150, 'location' => 'CMB',
                    'description' => 'Monsoon weather forced the vessel to reduce speed near Colombo.',
                    'final' => 'OPEN',
                ]],
            ],
            // In transit, 40 hours late (HIGH), customs hold under investigation
            [
                'number' => 'CT-DEMO-0007', 'customer' => $c1, 'carrier' => 'NOL',
                'origin' => 'JKT', 'destination' => 'RTM',
                'cargo' => 'Medical supplies', 'weight' => 4200, 'volume' => 19,
                'hours_since_departure' => 400, 'delay_hours' => 40,
                'exceptions' => [[
                    'type' => 'CUSTOMS_HOLD', 'severity' => 'HIGH', 'offset' => 390, 'location' => 'PSD',
                    'description' => 'Customs requested additional documents for inspection at the transshipment port.',
                    'final' => 'INVESTIGATING',
                ]],
            ],
            // In transit, 3 hours late (LOW), port congestion resolved
            [
                'number' => 'CT-DEMO-0008', 'customer' => $c3, 'carrier' => 'AUM',
                'origin' => 'PKG', 'destination' => 'ANR',
                'cargo' => 'Rubber and plastics', 'weight' => 24000, 'volume' => 80,
                'hours_since_departure' => 500, 'delay_hours' => 3,
                'exceptions' => [[
                    'type' => 'PORT_CONGESTION', 'severity' => 'MEDIUM', 'offset' => 392, 'location' => 'PSD',
                    'description' => 'Anchorage queue at Port Said delayed berthing; the vessel has since been cleared.',
                    'final' => 'RESOLVED',
                ]],
            ],
            // Picked up, waiting for the vessel
            [
                'number' => 'CT-DEMO-0009', 'customer' => $c2, 'carrier' => 'NOL',
                'origin' => 'SIN', 'destination' => 'RTM',
                'cargo' => 'Auto parts', 'weight' => 8800, 'volume' => 36,
                'hours_since_departure' => -12, 'delay_hours' => 0,
            ],
            // Picked up, documentation issue open
            [
                'number' => 'CT-DEMO-0010', 'customer' => $c3, 'carrier' => 'HCL',
                'origin' => 'LCH', 'destination' => 'HAM',
                'cargo' => 'Packaged food products', 'weight' => 14200, 'volume' => 52,
                'hours_since_departure' => -6, 'delay_hours' => 0,
                'exceptions' => [[
                    'type' => 'DOCUMENTATION_ISSUE', 'severity' => 'MEDIUM', 'offset' => -10, 'location' => 'origin',
                    'description' => 'The packing list is missing; the shipper has been notified.',
                    'final' => 'OPEN',
                ]],
            ],
            // Booked
            [
                'number' => 'CT-DEMO-0011', 'customer' => $c1, 'carrier' => 'SFC',
                'origin' => 'JKT', 'destination' => 'ANR',
                'cargo' => 'Coffee and spices', 'weight' => 11000, 'volume' => 45,
                'hours_since_departure' => -30, 'delay_hours' => 0,
            ],
            [
                'number' => 'CT-DEMO-0012', 'customer' => $c2, 'carrier' => 'AUM',
                'origin' => 'SIN', 'destination' => 'HAM',
                'cargo' => 'Optical equipment', 'weight' => 3100, 'volume' => 14,
                'hours_since_departure' => -50, 'delay_hours' => 0,
            ],
            // Created only
            [
                'number' => 'CT-DEMO-0013', 'customer' => $c3, 'carrier' => 'NOL',
                'origin' => 'PKG', 'destination' => 'RTM',
                'cargo' => 'Solar panels', 'weight' => 16500, 'volume' => 60,
                'hours_since_departure' => -120,
            ],
            [
                'number' => 'CT-DEMO-0014', 'customer' => $c1, 'carrier' => 'HCL',
                'origin' => 'LCH', 'destination' => 'ANR',
                'cargo' => 'Sports equipment', 'weight' => 7200, 'volume' => 33,
                'hours_since_departure' => -200,
            ],
            // Cancelled (BOOKED -> CANCELLED)
            [
                'number' => 'CT-DEMO-0015', 'customer' => $c2, 'carrier' => 'SFC',
                'origin' => 'JKT', 'destination' => 'HAM',
                'cargo' => 'Handicrafts', 'weight' => 2400, 'volume' => 12,
                'hours_since_departure' => -100,
                'custom_events' => [
                    [30, 'BOOKED', 'STATUS_UPDATE', 'origin', 'Booking confirmed with the carrier.'],
                    [6, 'CANCELLED', 'STATUS_UPDATE', 'origin', 'Booking cancelled at the customer\'s request.'],
                ],
            ],
            // In transit, 26 hours late (HIGH), misrouted container under investigation
            [
                'number' => 'CT-DEMO-0016', 'customer' => $c3, 'carrier' => 'NOL',
                'origin' => 'SIN', 'destination' => 'RTM',
                'cargo' => 'Retail merchandise', 'weight' => 19000, 'volume' => 66,
                'hours_since_departure' => 300, 'delay_hours' => 26,
                'exceptions' => [[
                    'type' => 'MISROUTED', 'severity' => 'HIGH', 'offset' => 160, 'location' => 'CMB',
                    'description' => 'The container was loaded on a vessel bound for a different port; rerouting is being arranged.',
                    'final' => 'INVESTIGATING',
                ]],
            ],
        ];
    }

    private function seedShipment(
        array $bp,
        array $users,
        array $carriers,
        array $locations,
        TrackingService $tracking,
        ExceptionService $exceptions
    ): void {
        if (Shipment::where('shipment_number', $bp['number'])->exists()) {
            return;
        }

        $operator = $users['operator@cargotrace.test'];

        $now = now()->startOfMinute();
        $hours = $bp['hours_since_departure'];
        $departureAt = $now->copy()->subHours($hours);
        $expectedArrival = $departureAt->copy()->addHours(self::VOYAGE_HOURS);

        $deliveredOffset = $bp['delivered_offset'] ?? self::DEFAULT_DELIVERED_OFFSET;
        $isCancelled = isset($bp['custom_events']);
        $isDelivered = ! $isCancelled && $hours >= $deliveredOffset;

        $estimatedArrival = (! $isCancelled && ! $isDelivered && $hours >= -60)
            ? $expectedArrival->copy()->addHours($bp['delay_hours'] ?? 0)
            : null;

        $shipment = Shipment::create([
            'shipment_number' => $bp['number'],
            'customer_id' => $users[$bp['customer']]->id,
            'carrier_id' => $carriers[$bp['carrier']]->id,
            'origin_id' => $locations[$bp['origin']]->id,
            'destination_id' => $locations[$bp['destination']]->id,
            'cargo_type' => $bp['cargo'],
            'weight_kg' => $bp['weight'],
            'volume_cbm' => $bp['volume'],
            'expected_departure' => $departureAt,
            'expected_arrival' => $expectedArrival,
            'estimated_arrival' => $estimatedArrival,
            'current_status' => ShipmentStatus::CREATED,
            'created_by' => $operator->id,
        ]);

        $events = $isCancelled
            ? $this->customEvents($bp, $now)
            : $this->voyageEvents($hours, $departureAt, $deliveredOffset);

        foreach ($bp['exceptions'] ?? [] as $exception) {
            $events[] = [
                'at' => $departureAt->copy()->addHours($exception['offset']),
                'status' => null,
                'type' => 'EXCEPTION',
                'loc' => $exception['location'],
                'description' => $exception['description'],
                'exception' => $exception,
            ];
        }

        // Oldest first (PHP's sort is stable, so equal times keep their order).
        usort($events, fn ($a, $b) => $a['at']->getTimestamp() <=> $b['at']->getTimestamp());

        foreach ($events as $event) {
            $location = $this->resolveLocation($event['loc'], $bp, $locations);

            $tracking->addEvent($shipment, [
                'event_type' => $event['type'],
                'status' => $event['status'],
                'location_id' => $location->id,
                'latitude' => $location->latitude,
                'longitude' => $location->longitude,
                'description' => $event['description'],
                'occurred_at' => $event['at']->toDateTimeString(),
                'is_exception' => $event['exception'] !== null,
            ], $operator);

            if ($event['exception'] !== null) {
                $this->createException($shipment, $operator, $event['exception'], $event['at'], $exceptions);
            }
        }
    }

    /**
     * Standard voyage: origin -> Colombo -> Port Said -> destination.
     * Only events that already happened (offset <= hours since departure) are created.
     */
    private function voyageEvents(int $hours, $departureAt, int $deliveredOffset): array
    {
        $template = [
            [-60, 'BOOKED', 'STATUS_UPDATE', 'origin', 'Booking confirmed with the carrier.'],
            [-24, 'PICKED_UP', 'STATUS_UPDATE', 'origin', 'Cargo picked up from the shipper and gated in at the origin port.'],
            [0, 'IN_TRANSIT', 'DEPARTED_PORT', 'origin', 'Vessel departed the origin port.'],
            [144, null, 'ARRIVED_PORT', 'CMB', 'Vessel arrived at Colombo for transshipment.'],
            [168, null, 'DEPARTED_PORT', 'CMB', 'Vessel departed Colombo.'],
            [384, null, 'ARRIVED_PORT', 'PSD', 'Vessel arrived at Port Said for the Suez Canal transit.'],
            [408, null, 'DEPARTED_PORT', 'PSD', 'Vessel departed Port Said.'],
            [$deliveredOffset - 12, null, 'ARRIVED_PORT', 'destination', 'Vessel arrived at the destination port.'],
            [$deliveredOffset, 'DELIVERED', 'DELIVERED', 'destination', 'Cargo delivered to the consignee.'],
        ];

        $events = [];

        foreach ($template as [$offset, $status, $type, $loc, $description]) {
            if ($offset > $hours) {
                continue;
            }

            $events[] = [
                'at' => $departureAt->copy()->addHours($offset),
                'status' => $status,
                'type' => $type,
                'loc' => $loc,
                'description' => $description,
                'exception' => null,
            ];
        }

        return $events;
    }

    private function customEvents(array $bp, $now): array
    {
        $events = [];

        foreach ($bp['custom_events'] as [$hoursAgo, $status, $type, $loc, $description]) {
            $events[] = [
                'at' => $now->copy()->subHours($hoursAgo),
                'status' => $status,
                'type' => $type,
                'loc' => $loc,
                'description' => $description,
                'exception' => null,
            ];
        }

        return $events;
    }

    private function resolveLocation(string $key, array $bp, array $locations): Location
    {
        return match ($key) {
            'origin' => $locations[$bp['origin']],
            'destination' => $locations[$bp['destination']],
            default => $locations[$key],
        };
    }

    private function createException(
        Shipment $shipment,
        User $operator,
        array $data,
        $detectedAt,
        ExceptionService $service
    ): void {
        $exception = $service->createException($shipment, $operator, [
            'type' => ExceptionType::from($data['type']),
            'severity' => Severity::from($data['severity']),
            'description' => $data['description'],
            'detected_at' => $detectedAt,
        ]);

        $path = match ($data['final']) {
            'INVESTIGATING' => [ExceptionStatus::INVESTIGATING],
            'RESOLVED' => [ExceptionStatus::INVESTIGATING, ExceptionStatus::RESOLVED],
            default => [],
        };

        foreach ($path as $status) {
            $exception = $service->transitionStatus($exception, $status, $operator);
        }
    }
}
