<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\WeatherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesCargoData;
use Tests\TestCase;

class WeatherIntegrationTest extends TestCase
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

    private function fakeWeather(): void
    {
        Http::fake([
            'api.open-meteo.com/*' => Http::response([
                'current' => [
                    'time' => '2026-12-05T20:00',
                    'temperature_2m' => 28.4,
                    'wind_speed_10m' => 12.3,
                    'precipitation' => 0.2,
                    'weather_code' => 2,
                ],
            ], 200),
        ]);
    }

    // ----- WeatherService ---------------------------------------------------

    public function test_service_returns_current_weather(): void
    {
        $this->fakeWeather();

        $weather = app(WeatherService::class)->current(1.2644, 103.8222);

        $this->assertTrue($weather['available']);
        $this->assertSame(28.4, $weather['temperature_c']);
        $this->assertSame(12.3, $weather['wind_speed_kmh']);
        $this->assertSame('Partly cloudy', $weather['condition']);
        $this->assertSame('Open-Meteo', $weather['source']);

        Http::assertSent(fn ($request) => str_contains($request->url(), 'latitude=1.26')
            && str_contains($request->url(), 'longitude=103.82'));
    }

    public function test_service_handles_http_errors(): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response([], 500)]);

        $weather = app(WeatherService::class)->current(1.2644, 103.8222);

        $this->assertFalse($weather['available']);
        $this->assertSame('http_error', $weather['reason']);
    }

    public function test_service_handles_timeouts_and_network_failures(): void
    {
        Http::fake(function () {
            throw new ConnectionException('Connection timed out');
        });

        $weather = app(WeatherService::class)->current(1.2644, 103.8222);

        $this->assertFalse($weather['available']);
        $this->assertSame('network_error', $weather['reason']);
    }

    public function test_service_handles_empty_responses(): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response(['unexpected' => 'payload'], 200)]);

        $weather = app(WeatherService::class)->current(1.2644, 103.8222);

        $this->assertFalse($weather['available']);
        $this->assertSame('empty_response', $weather['reason']);
    }

    public function test_service_rejects_invalid_coordinates_without_calling_the_api(): void
    {
        Http::fake();

        $weather = app(WeatherService::class)->current(120.0, 10.0);

        $this->assertFalse($weather['available']);
        $this->assertSame('invalid_coordinates', $weather['reason']);

        Http::assertNothingSent();
    }

    public function test_service_caches_successful_results(): void
    {
        $this->fakeWeather();

        $service = app(WeatherService::class);
        $service->current(1.2644, 103.8222);
        $service->current(1.2644, 103.8222);

        Http::assertSentCount(1);
    }

    public function test_service_respects_open_meteo_base_url_without_duplicating_forecast(): void
    {
        Http::fake([
            'weather.example.test/*' => Http::response([
                'current' => [
                    'time' => '2026-12-05T20:00',
                    'temperature_2m' => 25.0,
                    'wind_speed_10m' => 10.0,
                    'precipitation' => 0.0,
                    'weather_code' => 0,
                ],
            ], 200),
        ]);

        config()->set('cargotrace.external_apis.open_meteo.base_url', 'https://weather.example.test/v1/');
        $weather = app(WeatherService::class)->current(2.50, 104.50);
        $this->assertTrue($weather['available']);

        config()->set('cargotrace.external_apis.open_meteo.base_url', 'https://weather.example.test/v1/forecast');
        $weatherSecond = app(WeatherService::class)->current(3.50, 105.50);
        $this->assertTrue($weatherSecond['available']);

        Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://weather.example.test/v1/forecast?')
            && ! str_contains($request->url(), '/v1/v1')
            && ! str_contains($request->url(), '/forecast/forecast'));
        Http::assertSentCount(2);
    }

    public function test_service_respects_configured_cache_ttl_seconds(): void
    {
        $this->fakeWeather();

        config()->set('cargotrace.external_apis.open_meteo.cache_ttl_seconds', 60);
        $service = app(WeatherService::class);

        $service->current(10.10, 20.20);
        $service->current(10.10, 20.20);
        Http::assertSentCount(1);

        $this->travel(61)->seconds();
        $service->current(10.10, 20.20);
        Http::assertSentCount(2);

        config()->set('cargotrace.external_apis.open_meteo.cache_ttl_seconds', 0);
        $service->current(11.11, 21.21);
        $service->current(11.11, 21.21);
        Http::assertSentCount(4);
    }

    // ----- Endpoint ---------------------------------------------------------

    public function test_endpoint_uses_origin_when_shipment_has_no_tracked_position(): void
    {
        $this->fakeWeather();
        $shipment = $this->makeShipment($this->customer, $this->operator);

        $this->actingAs($this->operator)
            ->getJson("/shipments/{$shipment->id}/weather")
            ->assertOk()
            ->assertJsonPath('available', true)
            ->assertJsonPath('location', 'Test Origin (origin)');
    }

    public function test_endpoint_uses_the_latest_tracked_position(): void
    {
        $this->fakeWeather();
        $shipment = $this->makeShipment($this->customer, $this->operator);

        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'event_type' => 'ARRIVED_PORT',
            'location_id' => $shipment->destination_id,
            'latitude' => 51.9244,
            'longitude' => 4.4777,
            'description' => 'Arrived at the destination port.',
            'occurred_at' => now()->subHour(),
            'is_exception' => false,
            'created_by' => $this->operator->id,
        ]);

        $this->actingAs($this->operator)
            ->getJson("/shipments/{$shipment->id}/weather")
            ->assertOk()
            ->assertJsonPath('location', 'Test Destination');

        Http::assertSent(fn ($request) => str_contains($request->url(), 'latitude=51.92'));
    }

    public function test_weather_failure_does_not_break_the_endpoint(): void
    {
        Http::fake(['api.open-meteo.com/*' => Http::response([], 503)]);
        $shipment = $this->makeShipment($this->customer, $this->operator);

        $this->actingAs($this->operator)
            ->getJson("/shipments/{$shipment->id}/weather")
            ->assertOk()
            ->assertJsonPath('available', false)
            ->assertJsonPath('reason', 'http_error');
    }

    public function test_customer_can_see_weather_for_own_shipment_only(): void
    {
        $this->fakeWeather();
        $shipment = $this->makeShipment($this->customer, $this->operator);

        $this->actingAs($this->customer)
            ->getJson("/shipments/{$shipment->id}/weather")
            ->assertOk();

        $this->actingAs($this->otherCustomer)
            ->getJson("/shipments/{$shipment->id}/weather")
            ->assertNotFound();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $shipment = $this->makeShipment($this->customer, $this->operator);

        $this->get("/shipments/{$shipment->id}/weather")->assertRedirect(route('login'));
    }
}
