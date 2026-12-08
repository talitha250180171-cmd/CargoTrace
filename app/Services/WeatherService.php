<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Fetches current weather from the Open-Meteo API (https://open-meteo.com).
 * No API key is required. Data is licensed CC BY 4.0, so the UI shows attribution.
 *
 * Weather is INFORMATIONAL context only. It is never used to calculate or
 * predict shipment delays (delays come from EtaService).
 *
 * This service never throws: every failure (network error, timeout, HTTP error,
 * empty payload, invalid coordinates) is returned as an "unavailable" result so
 * a weather outage can never break a shipment page.
 *
 * Optional config (config/cargotrace.php external_apis.open_meteo), all with safe defaults:
 *   base_url, timeout_seconds, cache_ttl_seconds
 */
class WeatherService
{
    /**
     * @return array<string, mixed>
     */
    public function current(float $latitude, float $longitude): array
    {
        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            return $this->unavailable('invalid_coordinates');
        }

        // Weather does not change within ~1 km, so rounding improves cache hits.
        $lat = round($latitude, 2);
        $lng = round($longitude, 2);
        $cacheKey = "weather.current.{$lat}.{$lng}";

        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return $cached;
        }

        $result = $this->fetch($lat, $lng);

        $ttlSeconds = (int) config('cargotrace.external_apis.open_meteo.cache_ttl_seconds', 1800);

        // Successful results are cached for a while; failures only briefly so
        // an outage does not hammer the external service.
        if ($result['available']) {
            if ($ttlSeconds > 0) {
                Cache::put($cacheKey, $result, now()->addSeconds($ttlSeconds));
            }
        } else {
            Cache::put($cacheKey, $result, now()->addMinute());
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    private function fetch(float $lat, float $lng): array
    {
        $timeoutSeconds = max(1, (int) config('cargotrace.external_apis.open_meteo.timeout_seconds', 5));

        try {
            $response = Http::timeout($timeoutSeconds)
                ->connectTimeout(min(3, $timeoutSeconds))
                ->acceptJson()
                ->get(
                    $this->endpointUrl(),
                    [
                        'latitude' => $lat,
                        'longitude' => $lng,
                        'current' => 'temperature_2m,wind_speed_10m,precipitation,weather_code',
                        'timezone' => 'auto',
                    ]
                );
        } catch (Throwable $e) {
            Log::warning('Weather request failed.', ['error' => $e->getMessage()]);

            return $this->unavailable('network_error');
        }

        if ($response->failed()) {
            Log::warning('Weather API returned an error.', ['status' => $response->status()]);

            return $this->unavailable('http_error');
        }

        $current = $response->json('current');

        if (! is_array($current) || ! isset($current['temperature_2m'])) {
            return $this->unavailable('empty_response');
        }

        return [
            'available' => true,
            'temperature_c' => (float) $current['temperature_2m'],
            'wind_speed_kmh' => isset($current['wind_speed_10m']) ? (float) $current['wind_speed_10m'] : null,
            'precipitation_mm' => isset($current['precipitation']) ? (float) $current['precipitation'] : null,
            'condition' => $this->describe($current['weather_code'] ?? null),
            'observed_at' => $current['time'] ?? null,
            'source' => 'Open-Meteo',
        ];
    }

    /**
     * Resolve the Open-Meteo forecast endpoint without duplicating /v1 or /forecast.
     */
    private function endpointUrl(): string
    {
        $baseUrl = rtrim(
            trim((string) config('cargotrace.external_apis.open_meteo.base_url', 'https://api.open-meteo.com/v1')),
            '/'
        );

        if ($baseUrl === '') {
            $baseUrl = 'https://api.open-meteo.com/v1';
        }

        if (str_ends_with($baseUrl, '/forecast')) {
            return $baseUrl;
        }

        return $baseUrl . '/forecast';
    }

    /**
     * @return array<string, mixed>
     */
    private function unavailable(string $reason): array
    {
        return [
            'available' => false,
            'reason' => $reason,
            'message' => 'Weather data is currently unavailable.',
        ];
    }

    /**
     * WMO weather interpretation codes used by Open-Meteo.
     */
    private function describe(mixed $code): string
    {
        return match ((int) $code) {
            0 => 'Clear sky',
            1 => 'Mainly clear',
            2 => 'Partly cloudy',
            3 => 'Overcast',
            45, 48 => 'Fog',
            51, 53, 55 => 'Drizzle',
            56, 57 => 'Freezing drizzle',
            61, 63, 65 => 'Rain',
            66, 67 => 'Freezing rain',
            71, 73, 75, 77 => 'Snow',
            80, 81, 82 => 'Rain showers',
            85, 86 => 'Snow showers',
            95 => 'Thunderstorm',
            96, 99 => 'Thunderstorm with hail',
            default => 'Unknown conditions',
        };
    }
}
