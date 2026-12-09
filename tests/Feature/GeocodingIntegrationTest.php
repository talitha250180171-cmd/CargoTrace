<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\GeocodingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesCargoData;
use Tests\TestCase;

class GeocodingIntegrationTest extends TestCase
{
    use RefreshDatabase, CreatesCargoData;

    private User $admin;
    private User $operator;
    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->makeUser(UserRole::ADMIN, 'admin@geo.test');
        $this->operator = $this->makeUser(UserRole::OPERATOR, 'operator@geo.test');
        $this->customer = $this->makeUser(UserRole::CUSTOMER, 'customer@geo.test');
    }

    public function test_service_geocodes_location_with_user_agent_and_caches_result(): void
    {
        config()->set('cargotrace.external_apis.nominatim.user_agent', 'CargoTrace-TestSuite/1.0');
        config()->set('cargotrace.external_apis.nominatim.base_url', 'https://nominatim.openstreetmap.org');

        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                [
                    'lat' => '1.2644000',
                    'lon' => '103.8222000',
                    'display_name' => 'Port of Singapore, Singapore',
                ],
            ], 200),
        ]);

        $service = app(GeocodingService::class);
        $first = $service->geocode('Port of Singapore, Singapore');
        $second = $service->geocode('  port   of singapore, singapore ');

        $this->assertTrue($first['available']);
        $this->assertEqualsWithDelta(1.2644, $first['latitude'], 0.0001);
        $this->assertEqualsWithDelta(103.8222, $first['longitude'], 0.0001);
        $this->assertSame('Port of Singapore, Singapore', $first['display_name']);
        $this->assertSame($first, $second);

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->hasHeader('User-Agent', 'CargoTrace-TestSuite/1.0')
            && str_starts_with($request->url(), 'https://nominatim.openstreetmap.org/search?')
            && ! str_contains($request->url(), '/search/search'));
    }

    public function test_service_handles_http_network_and_not_found_gracefully(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => function ($request) {
                $query = (string) ($request->data()['q'] ?? '');

                if (str_contains($query, 'NetworkFail')) {
                    throw new ConnectionException('Connection timed out');
                }

                if (str_contains($query, 'HttpError')) {
                    return Http::response([], 503);
                }

                return Http::response([], 200);
            },
        ]);

        $empty = app(GeocodingService::class)->geocode('Unknown Port XYZ');
        $this->assertFalse($empty['available']);
        $this->assertSame('not_found', $empty['reason']);

        $httpErr = app(GeocodingService::class)->geocode('HttpError Port ABC');
        $this->assertFalse($httpErr['available']);
        $this->assertSame('http_error', $httpErr['reason']);

        $networkErr = app(GeocodingService::class)->geocode('NetworkFail Port 123');
        $this->assertFalse($networkErr['available']);
        $this->assertSame('network_error', $networkErr['reason']);
    }

    public function test_admin_can_call_geocode_endpoint_and_non_admin_is_blocked(): void
    {
        $this->get(route('admin.locations.geocode', ['query' => 'Rotterdam, Netherlands']))
            ->assertRedirect(route('login'));

        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                [
                    'lat' => '51.9244',
                    'lon' => '4.4777',
                    'display_name' => 'Rotterdam, Netherlands',
                ],
            ], 200),
        ]);

        $this->actingAs($this->admin)
            ->getJson(route('admin.locations.geocode', ['query' => 'Rotterdam, Netherlands']))
            ->assertOk()
            ->assertJsonPath('available', true)
            ->assertJsonPath('display_name', 'Rotterdam, Netherlands');

        $this->actingAs($this->operator)
            ->getJson(route('admin.locations.geocode', ['query' => 'Rotterdam, Netherlands']))
            ->assertForbidden();

        $this->actingAs($this->customer)
            ->getJson(route('admin.locations.geocode', ['query' => 'Rotterdam, Netherlands']))
            ->assertForbidden();
    }
}
