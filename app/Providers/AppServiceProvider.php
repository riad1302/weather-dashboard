<?php

namespace App\Providers;

use App\Contracts\GeocoderInterface;
use App\Contracts\WeatherServiceInterface;
use App\Services\Geocoding\OpenMeteoGeocoder;
use App\Services\Weather\WeatherAiService;
use App\Transformers\GeocodingTransformer;
use App\Transformers\WeatherReportTransformer;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * Interfaces are bound to their concrete implementations here, so the rest
     * of the app depends only on the contracts. Swapping providers is a
     * one-line change.
     */
    public function register(): void
    {
        $this->app->bind(GeocoderInterface::class, function ($app): OpenMeteoGeocoder {
            $config = $app['config']->get('weather');

            return new OpenMeteoGeocoder(
                http: $app->make(Http::class),
                cache: $app->make(Cache::class),
                transformer: $app->make(GeocodingTransformer::class),
                config: [
                    'base_url' => $config['geocoder']['base_url'],
                    'timeout' => $config['geocoder']['timeout'],
                    'lang' => $config['defaults']['lang'],
                    'cache_ttl' => $config['cache']['geocode_ttl'],
                ],
            );
        });

        $this->app->bind(WeatherServiceInterface::class, function ($app): WeatherAiService {
            return new WeatherAiService(
                http: $app->make(Http::class),
                cache: $app->make(Cache::class),
                geocoder: $app->make(GeocoderInterface::class),
                transformer: $app->make(WeatherReportTransformer::class),
                config: $app['config']->get('weather'),
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
