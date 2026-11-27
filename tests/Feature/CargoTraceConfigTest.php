<?php

namespace Tests\Feature;

use Tests\TestCase;

class CargoTraceConfigTest extends TestCase
{
    public function test_cargotrace_provisional_scenario_and_delay_config_are_loaded(): void
    {
        $this->assertSame(12, config('cargotrace.scenario.delay_threshold_hours'));
        $this->assertSame('Southeast Asia -> Europe', config('cargotrace.scenario.route_focus'));
        $this->assertSame('CUSTOMS_HOLD', config('cargotrace.scenario.main_exception'));
        $this->assertSame('on-time delivery rate', config('cargotrace.scenario.kpi_name'));

        $this->assertSame(6, config('cargotrace.delay.severity_thresholds.low_max_hours'));
        $this->assertSame(24, config('cargotrace.delay.severity_thresholds.medium_max_hours'));

        $this->assertSame(5, config('cargotrace.external_apis.open_meteo.timeout_seconds'));
        $this->assertSame(5, config('cargotrace.external_apis.nominatim.timeout_seconds'));
    }

    public function test_cargotrace_scenario_config_can_be_overridden_at_runtime(): void
    {
        config()->set('cargotrace.scenario.delay_threshold_hours', 24);
        config()->set('cargotrace.scenario.main_exception', 'WEATHER_DELAY');

        $this->assertSame(24, config('cargotrace.scenario.delay_threshold_hours'));
        $this->assertSame('WEATHER_DELAY', config('cargotrace.scenario.main_exception'));
    }

    public function test_api_user_endpoint_returns_401_json_when_unauthenticated(): void
    {
        $response = $this->getJson('/api/user');

        $response->assertStatus(401)
            ->assertJsonStructure(['message']);
    }
}
