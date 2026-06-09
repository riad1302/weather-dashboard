<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Weather Provider (weather-ai.co)
    |--------------------------------------------------------------------------
    |
    | Credentials and base URL for the WeatherAI REST API. The API is keyed by
    | a Bearer token prefixed with "wai_". See https://weather-ai.co/docs.
    |
    */

    'provider' => [
        'base_url' => env('WEATHER_API_URL', 'https://api.weather-ai.co'),
        'key' => env('WEATHER_API_KEY'),
        'timeout' => (int) env('WEATHER_API_TIMEOUT', 10),
        'retries' => (int) env('WEATHER_API_RETRIES', 2),
    ],

    /*
    |--------------------------------------------------------------------------
    | Geocoding Provider (Open-Meteo)
    |--------------------------------------------------------------------------
    |
    | WeatherAI is queried by latitude/longitude, so city-name searches are
    | resolved to coordinates first. Open-Meteo's geocoding API is free and
    | requires no API key. See https://open-meteo.com/en/docs/geocoding-api.
    |
    */

    'geocoder' => [
        'base_url' => env('GEOCODER_API_URL', 'https://geocoding-api.open-meteo.com/v1'),
        'timeout' => (int) env('GEOCODER_API_TIMEOUT', 10),
    ],

    /*
    |--------------------------------------------------------------------------
    | Defaults
    |--------------------------------------------------------------------------
    */

    'defaults' => [
        'units' => env('WEATHER_UNITS', 'metric'), // metric | imperial
        'days' => (int) env('WEATHER_FORECAST_DAYS', 7),
        'lang' => env('WEATHER_LANG', 'en'),
        'ai_summary' => (bool) env('WEATHER_AI_SUMMARY', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache TTLs (seconds)
    |--------------------------------------------------------------------------
    |
    | Weather data is volatile but not real-time; geocoding results are stable.
    | Caching cuts latency and keeps us comfortably inside the provider quota.
    |
    */

    'cache' => [
        'weather_ttl' => (int) env('WEATHER_CACHE_TTL', 600),       // 10 minutes
        'geocode_ttl' => (int) env('GEOCODER_CACHE_TTL', 86400),    // 24 hours
    ],

];
