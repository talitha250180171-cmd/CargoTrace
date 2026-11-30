<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Provisional Scenario Parameters (Configurable via .env)
    |--------------------------------------------------------------------------
    | IMPORTANT: The default values below (12 hours, Southeast Asia -> Europe,
    | CUSTOMS_HOLD, on-time delivery rate) are provisional Group A examples
    | from the assignment specification. Update them in .env once your
    | assigned group/individual scenario is confirmed by the lecturer.
    */
    'scenario' => [
        'delay_threshold_hours' => (int) env('DELAY_THRESHOLD_HOURS', 12),
        'route_focus' => env('ROUTE_FOCUS', 'Southeast Asia -> Europe'),
        'main_exception' => env('MAIN_EXCEPTION', 'CUSTOMS_HOLD'),
        'kpi_name' => env('CARGOTRACE_KPI', 'on-time delivery rate'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Delay Severity Thresholds (Hours)
    |--------------------------------------------------------------------------
    | A shipment is considered delayed whenever estimated_arrival > expected_arrival.
    | Severity classification is kept separate from the scenario alert threshold:
    |   - 0 < delay <= low_max_hours        => LOW (default: 6h)
    |   - low_max_hours < delay <= med_max  => MEDIUM (default: >6h to 24h)
    |   - delay > medium_max_hours          => HIGH (default: >24h)
    */
    'delay' => [
        'severity_thresholds' => [
            'low_max_hours' => (int) env('CARGOTRACE_SEVERITY_LOW_MAX_HOURS', 6),
            'medium_max_hours' => (int) env('CARGOTRACE_SEVERITY_MEDIUM_MAX_HOURS', 24),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Pagination & UI Defaults
    |--------------------------------------------------------------------------
    */
    'pagination' => [
        'per_page' => (int) env('CARGOTRACE_PER_PAGE', 15),
        'max_per_page' => (int) env('CARGOTRACE_MAX_PER_PAGE', 100),
    ],

    /*
    |--------------------------------------------------------------------------
    | External APIs (Open-Meteo Weather & Nominatim Geocoding)
    |--------------------------------------------------------------------------
    | Weather data is strictly informational and must never be presented as
    | proof or prediction of shipment delay.
    */
    'external_apis' => [
        'open_meteo' => [
            'base_url' => env('OPEN_METEO_BASE_URL', 'https://api.open-meteo.com/v1'),
            'timeout_seconds' => (int) env('OPEN_METEO_TIMEOUT', 5),
            'cache_ttl_seconds' => (int) env('OPEN_METEO_CACHE_TTL', 1800),
        ],
        'nominatim' => [
            'base_url' => env('NOMINATIM_BASE_URL', 'https://nominatim.openstreetmap.org'),
            'user_agent' => env('NOMINATIM_USER_AGENT', 'CargoTrace-AcademicProject/1.0'),
            'timeout_seconds' => (int) env('NOMINATIM_TIMEOUT', 5),
            'cache_ttl_seconds' => (int) env('NOMINATIM_CACHE_TTL', 86400),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Tracking Event Validation
    |--------------------------------------------------------------------------
    */
    'tracking' => [
        // Allow up to five minutes of clock difference for submitted events.
        'future_tolerance_minutes' => (int) env(
            'TRACKING_FUTURE_TOLERANCE_MINUTES',
            5
        ),
    ],

];
