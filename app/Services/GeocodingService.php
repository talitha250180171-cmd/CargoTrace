<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Resolves place names/addresses to geographic coordinates via OpenStreetMap Nominatim.
 *
 * Follows Nominatim usage policy by sending an identifiable User-Agent header,
 * applying request timeouts, caching results, and failing gracefully so Location
 * management never depends on external geocoding availability.
 */
class GeocodingService
{
    /**
     * @return array<string, mixed>
     */
    public function geocode(string $query): array
    {
        $normalized = trim(preg_replace('/\s+/', ' ', $query) ?? '');

        if (mb_strlen($normalized) < 2) {
            return $this->unavailable('empty_query', 'Enter a location name, city, or country to look up coordinates.');
        }

        $cacheKey = 'nominatim.geocode.' . sha1(mb_strtolower($normalized));
        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return $cached;
        }

        $result = $this->fetch($normalized);
        $ttlSeconds = (int) config('cargotrace.external_apis.nominatim.cache_ttl_seconds', 86400);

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
    private function fetch(string $query): array
    {
        $timeoutSeconds = max(1, (int) config('cargotrace.external_apis.nominatim.timeout_seconds', 5));
        $userAgent = trim((string) config('cargotrace.external_apis.nominatim.user_agent', 'CargoTrace-AcademicProject/1.0'));

        if ($userAgent === '') {
            $userAgent = 'CargoTrace-AcademicProject/1.0';
        }

        try {
            $response = Http::withHeaders([
                'User-Agent' => $userAgent,
            ])
                ->timeout($timeoutSeconds)
                ->connectTimeout(min(3, $timeoutSeconds))
                ->acceptJson()
                ->get($this->endpointUrl(), [
                    'q' => $query,
                    'format' => 'jsonv2',
                    'limit' => 1,
                ]);
        } catch (Throwable $e) {
            Log::warning('Nominatim geocoding request failed.', ['error' => $e->getMessage()]);

            return $this->unavailable('network_error');
        }

        if ($response->failed()) {
            Log::warning('Nominatim API returned an error.', ['status' => $response->status()]);

            return $this->unavailable('http_error');
        }

        $payload = $response->json();
        $first = is_array($payload) && isset($payload[0]) && is_array($payload[0]) ? $payload[0] : null;

        if ($first === null || ! isset($first['lat'], $first['lon']) || ! is_numeric($first['lat']) || ! is_numeric($first['lon'])) {
            return $this->unavailable('not_found', 'No matching coordinates found. Please enter latitude and longitude manually.');
        }

        $latitude = round((float) $first['lat'], 7);
        $longitude = round((float) $first['lon'], 7);

        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            return $this->unavailable('invalid_coordinates');
        }

        return [
            'available' => true,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'display_name' => (string) ($first['display_name'] ?? $query),
            'source' => 'OpenStreetMap Nominatim',
        ];
    }

    private function endpointUrl(): string
    {
        $baseUrl = rtrim(
            trim((string) config('cargotrace.external_apis.nominatim.base_url', 'https://nominatim.openstreetmap.org')),
            '/'
        );

        if ($baseUrl === '') {
            $baseUrl = 'https://nominatim.openstreetmap.org';
        }

        if (str_ends_with($baseUrl, '/search')) {
            return $baseUrl;
        }

        return $baseUrl . '/search';
    }

    /**
     * @return array<string, mixed>
     */
    private function unavailable(
        string $reason,
        string $message = 'Geocoding service is currently unavailable. Please enter latitude and longitude manually.'
    ): array {
        return [
            'available' => false,
            'reason' => $reason,
            'message' => $message,
        ];
    }
}
