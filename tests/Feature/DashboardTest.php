<?php

namespace Tests\Feature;

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Enums\UserRole;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesCargoData;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use CreatesCargoData;
    use RefreshDatabase;

    public function test_guest_cannot_access_dashboard(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_dashboard_handles_empty_database_safely(): void
    {
        $admin = $this->makeUser(UserRole::ADMIN, 'admin@dash.test');

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Total Shipments')
            ->assertSee('0.0%')
            ->assertSee('No shipments found.')
            ->assertSee('No delayed shipments.')
            ->assertSee('No open exceptions.');

        $summary = app(DashboardService::class)->getSummary($admin);

        $this->assertSame(0, $summary['stats']['total_shipments']);
        $this->assertSame(0.0, $summary['rates']['delay_rate']);
        $this->assertSame(0.0, $summary['rates']['exception_rate']);
        $this->assertSame(0.0, $summary['rates']['on_time_delivery_rate']);
    }

    public function test_admin_and_operator_see_accurate_real_database_metrics_and_configurable_scenario(): void
    {
        config()->set('cargotrace.scenario.delay_threshold_hours', 10);
        config()->set('cargotrace.scenario.kpi_name', 'custom on-time KPI');

        $admin = $this->makeUser(UserRole::ADMIN, 'admin@metrics.test');
        $operator = $this->makeUser(UserRole::OPERATOR, 'op@metrics.test');
        $customer = $this->makeUser(UserRole::CUSTOMER, 'cust@metrics.test');

        $carrierTwo = Carrier::create([
            'name' => 'Ocean Express',
            'code' => 'OEX',
            'contact_email' => 'ops@oex.test',
            'is_active' => true,
        ]);

        // 1. In transit & delayed (15h >= 10h threshold) with an OPEN exception
        $s1 = $this->makeShipment($customer, $operator, [
            'shipment_number' => 'CT-DASH-001',
            'current_status' => ShipmentStatus::IN_TRANSIT,
            'is_delayed' => true,
            'delay_hours' => 15.00,
            'delay_severity' => Severity::MEDIUM,
        ]);

        ShipmentException::create([
            'shipment_id' => $s1->id,
            'type' => ExceptionType::CUSTOMS_HOLD,
            'severity' => Severity::MEDIUM,
            'status' => ExceptionStatus::OPEN,
            'description' => 'Awaiting customs clearance.',
            'detected_at' => now()->subHours(2),
            'created_by' => $operator->id,
        ]);

        // 2. Delivered on time
        $this->makeShipment($customer, $operator, [
            'shipment_number' => 'CT-DASH-002',
            'carrier_id' => $carrierTwo->id,
            'current_status' => ShipmentStatus::DELIVERED,
            'is_delayed' => false,
            'delay_hours' => 0,
        ]);

        // 3. Delivered late (4h < 10h threshold) with a RESOLVED exception
        $s3 = $this->makeShipment($customer, $operator, [
            'shipment_number' => 'CT-DASH-003',
            'current_status' => ShipmentStatus::DELIVERED,
            'is_delayed' => true,
            'delay_hours' => 4.00,
            'delay_severity' => Severity::LOW,
        ]);

        ShipmentException::create([
            'shipment_id' => $s3->id,
            'type' => ExceptionType::WEATHER_DELAY,
            'severity' => Severity::LOW,
            'status' => ExceptionStatus::RESOLVED,
            'description' => 'Minor storm delay resolved.',
            'detected_at' => now()->subDays(2),
            'resolved_at' => now()->subDay(),
            'created_by' => $operator->id,
        ]);

        $summary = app(DashboardService::class)->getSummary($operator);

        $this->assertSame(3, $summary['stats']['total_shipments']);
        $this->assertSame(1, $summary['stats']['in_transit_shipments']);
        $this->assertSame(2, $summary['stats']['delivered_shipments']);
        $this->assertSame(2, $summary['stats']['delayed_shipments']);
        $this->assertSame(1, $summary['stats']['threshold_delayed_shipments']);
        $this->assertSame(1, $summary['stats']['open_exceptions']);

        // 2/3 delayed = 66.7%, 2/3 with exceptions = 66.7%, 1/2 delivered on time = 50.0%
        $this->assertSame(66.7, $summary['rates']['delay_rate']);
        $this->assertSame(66.7, $summary['rates']['exception_rate']);
        $this->assertSame(50.0, $summary['rates']['on_time_delivery_rate']);

        $this->assertContains('Test Carrier', $summary['charts']['by_carrier']['labels']);
        $this->assertContains('Ocean Express', $summary['charts']['by_carrier']['labels']);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('CT-DASH-001')
            ->assertSee('CT-DASH-002')
            ->assertSee('CT-DASH-003')
            ->assertSee('66.7%')
            ->assertSee('50.0%')
            ->assertSee('1 exceeding 10h threshold')
            ->assertSee('Custom on-time KPI')
            ->assertSee('shipmentsByStatusChart')
            ->assertSee('shipmentsByCarrierChart');
    }

    public function test_customer_only_sees_own_shipments_metrics_and_exceptions_on_dashboard(): void
    {
        $operator = $this->makeUser(UserRole::OPERATOR, 'op@iso.test');
        $customerA = $this->makeUser(UserRole::CUSTOMER, 'a@iso.test');
        $customerB = $this->makeUser(UserRole::CUSTOMER, 'b@iso.test');

        $carrierB = Carrier::create([
            'name' => 'Secret Carrier B',
            'code' => 'SCB',
            'contact_email' => 'ops@scb.test',
            'is_active' => true,
        ]);

        // Customer A: 1 on-time delivered shipment, 0 exceptions
        $this->makeShipment($customerA, $operator, [
            'shipment_number' => 'CT-CUST-A-1',
            'current_status' => ShipmentStatus::DELIVERED,
            'is_delayed' => false,
            'delay_hours' => 0,
        ]);

        // Customer B: 1 delayed shipment with OPEN exception and distinct carrier
        $shipmentB = $this->makeShipment($customerB, $operator, [
            'shipment_number' => 'CT-CUST-B-999',
            'carrier_id' => $carrierB->id,
            'current_status' => ShipmentStatus::IN_TRANSIT,
            'is_delayed' => true,
            'delay_hours' => 30.00,
            'delay_severity' => Severity::HIGH,
        ]);

        ShipmentException::create([
            'shipment_id' => $shipmentB->id,
            'type' => ExceptionType::MISROUTED,
            'severity' => Severity::HIGH,
            'status' => ExceptionStatus::OPEN,
            'description' => 'Customer B private exception.',
            'detected_at' => now()->subHour(),
            'created_by' => $operator->id,
        ]);

        $summaryA = app(DashboardService::class)->getSummary($customerA);

        $this->assertSame(1, $summaryA['stats']['total_shipments']);
        $this->assertSame(0, $summaryA['stats']['in_transit_shipments']);
        $this->assertSame(1, $summaryA['stats']['delivered_shipments']);
        $this->assertSame(0, $summaryA['stats']['delayed_shipments']);
        $this->assertSame(0, $summaryA['stats']['open_exceptions']);
        $this->assertSame(100.0, $summaryA['rates']['on_time_delivery_rate']);
        $this->assertNotContains('Secret Carrier B', $summaryA['charts']['by_carrier']['labels']);

        $this->actingAs($customerA)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('CT-CUST-A-1')
            ->assertSee('100.0%')
            ->assertDontSee('CT-CUST-B-999')
            ->assertDontSee('Secret Carrier B')
            ->assertDontSee('MISROUTED');
    }

    public function test_dashboard_and_shipment_detail_render_real_map_coordinates_respecting_visibility(): void
    {
        $operator = $this->makeUser(UserRole::OPERATOR, 'op@map.test');
        $customerA = $this->makeUser(UserRole::CUSTOMER, 'cust-a@map.test');
        $customerB = $this->makeUser(UserRole::CUSTOMER, 'cust-b@map.test');

        $checkpointHub = Location::create([
            'name' => 'Port Klang Hub',
            'city' => 'Klang',
            'country' => 'Malaysia',
            'latitude' => 3.0005000,
            'longitude' => 101.3910000,
        ]);

        $shipmentA = $this->makeShipment($customerA, $operator, [
            'shipment_number' => 'CT-MAP-A1',
            'current_status' => ShipmentStatus::IN_TRANSIT,
        ]);

        TrackingEvent::create([
            'shipment_id' => $shipmentA->id,
            'event_type' => 'ARRIVED_PORT',
            'status' => ShipmentStatus::IN_TRANSIT,
            'location_id' => $checkpointHub->id,
            'description' => 'Arrived at transit hub',
            'occurred_at' => now()->subHours(2),
            'is_exception' => false,
            'created_by' => $operator->id,
        ]);

        $this->makeShipment($customerB, $operator, [
            'shipment_number' => 'CT-MAP-B2',
            'current_status' => ShipmentStatus::BOOKED,
        ]);

        $operatorSummary = app(DashboardService::class)->getSummary($operator);
        $this->assertCount(2, $operatorSummary['map_shipments']);

        $customerASummary = app(DashboardService::class)->getSummary($customerA);
        $this->assertCount(1, $customerASummary['map_shipments']);
        $this->assertSame('CT-MAP-A1', $customerASummary['map_shipments'][0]['shipment_number']);
        $this->assertEqualsWithDelta(3.0005, $customerASummary['map_shipments'][0]['latest_point']['lat'], 0.0001);
        $this->assertSame('Port Klang Hub', $customerASummary['map_shipments'][0]['latest_point']['location_name']);

        $this->actingAs($customerA)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('logisticsOverviewMap')
            ->assertSee('CT-MAP-A1')
            ->assertDontSee('CT-MAP-B2');

        $this->actingAs($customerA)
            ->get(route('shipments.show', $shipmentA->id))
            ->assertOk()
            ->assertSee('shipmentTrackingMap')
            ->assertSee('Port Klang Hub')
            ->assertSee('3.0005');
    }

    public function test_dashboard_summary_api_requires_authentication(): void
    {
        $this->getJson('/api/dashboard/summary')->assertUnauthorized();
    }

    public function test_dashboard_summary_api_returns_role_scoped_real_metrics(): void
    {
        $operator = $this->makeUser(UserRole::OPERATOR, 'op@api-dash.test');
        $customerA = $this->makeUser(UserRole::CUSTOMER, 'a@api-dash.test');
        $customerB = $this->makeUser(UserRole::CUSTOMER, 'b@api-dash.test');

        $shipA = $this->makeShipment($customerA, $operator, [
            'shipment_number' => 'CT-APIDASH-A',
            'current_status' => ShipmentStatus::DELIVERED,
            'is_delayed' => false,
            'delay_hours' => 0,
        ]);

        $shipB = $this->makeShipment($customerB, $operator, [
            'shipment_number' => 'CT-APIDASH-B',
            'current_status' => ShipmentStatus::IN_TRANSIT,
            'is_delayed' => true,
            'delay_hours' => 18,
            'delay_severity' => Severity::MEDIUM,
        ]);

        ShipmentException::create([
            'shipment_id' => $shipB->id,
            'type' => ExceptionType::CUSTOMS_HOLD,
            'severity' => Severity::HIGH,
            'status' => ExceptionStatus::OPEN,
            'description' => 'Private exception for customer B.',
            'detected_at' => now()->subHour(),
            'created_by' => $operator->id,
        ]);

        Sanctum::actingAs($operator);
        $this->getJson('/api/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('data.stats.total_shipments', 2)
            ->assertJsonPath('data.stats.open_exceptions', 1)
            ->assertJsonStructure([
                'data' => [
                    'stats' => ['total_shipments', 'in_transit_shipments', 'delivered_shipments', 'delayed_shipments', 'open_exceptions'],
                    'rates' => ['delay_rate', 'exception_rate', 'on_time_delivery_rate'],
                    'charts' => ['by_status', 'by_carrier'],
                    'lists' => ['recent_shipments', 'delayed_shipments', 'open_exceptions'],
                    'map_shipments',
                    'scenario',
                ],
            ]);

        Sanctum::actingAs($customerA);
        $this->getJson('/api/dashboard/summary')
            ->assertOk()
            ->assertJsonPath('data.stats.total_shipments', 1)
            ->assertJsonPath('data.stats.open_exceptions', 0)
            ->assertSee($shipA->shipment_number)
            ->assertDontSee($shipB->shipment_number)
            ->assertDontSee('Private exception for customer B.');
    }
}
