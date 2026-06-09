<?php

declare(strict_types=1);

namespace App\Services\Geocoding;

use App\Contracts\GeocoderInterface;
use App\DTOs\Location;
use App\Exceptions\LocationNotFoundException;
use App\Exceptions\WeatherServiceException;
use App\Transformers\GeocodingTransformer;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Resolves city names to coordinates using Open-Meteo's free geocoding API.
 *
 * Results are cached for a long TTL since a city's coordinates do not change.
 */
final class OpenMeteoGeocoder implements GeocoderInterface
{
    private const PROVIDER = 'open-meteo';

    public function __construct(
        private readonly Http $http,
        private readonly Cache $cache,
        private readonly GeocodingTransformer $transformer,
        private readonly array $config,
    ) {}

    public function geocode(string $city): Location
    {
        $city = trim($city);

        $cacheKey = 'geocode:'.md5(mb_strtolower($city));

        // Cache the primitive result array, not the DTO. Serialising objects to
        // a file/redis cache can deserialise back as __PHP_Incomplete_Class; a
        // plain array is always safe to round-trip. The DTO is rebuilt here.
        $result = $this->cache->remember(
            $cacheKey,
            $this->config['cache_ttl'],
            fn (): array => $this->fetch($city),
        );

        return $this->transformer->toLocation($result);
    }

    /**
     * @return array<string, mixed>
     */
    private function fetch(string $city): array
    {
        try {
            $response = $this->http
                ->baseUrl($this->config['base_url'])
                ->timeout($this->config['timeout'])
                ->acceptJson()
                ->get('/search', [
                    'name' => $city,
                    'count' => 1,
                    'language' => $this->config['lang'],
                    'format' => 'json',
                ]);
        } catch (ConnectionException $e) {
            Log::warning('Geocoding provider unreachable', [
                'provider' => self::PROVIDER,
                'city' => $city,
                'exception' => $e->getMessage(),
            ]);

            throw WeatherServiceException::unreachable(self::PROVIDER, $e);
        }

        if ($response->failed()) {
            Log::warning('Geocoding provider request failed', [
                'provider' => self::PROVIDER,
                'city' => $city,
                'status' => $response->status(),
            ]);

            throw WeatherServiceException::fromProvider(self::PROVIDER, $response->status());
        }

        try {
            $results = $response->json('results');
        } catch (Throwable $e) {
            Log::warning('Geocoding provider returned malformed payload', [
                'provider' => self::PROVIDER,
                'city' => $city,
                'exception' => $e->getMessage(),
            ]);

            throw WeatherServiceException::malformed(self::PROVIDER);
        }

        if (empty($results) || ! is_array($results)) {
            // Not an error condition — a simple "no such place". Logged at a
            // lower level so it doesn't pollute the warning channel.
            Log::info('Geocoding found no match', ['city' => $city]);

            throw new LocationNotFoundException($city);
        }

        return $results[0];
    }
}
