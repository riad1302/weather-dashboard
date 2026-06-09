<?php

declare(strict_types=1);

namespace App\Services\Weather;

use App\Contracts\GeocoderInterface;
use App\Contracts\WeatherServiceInterface;
use App\DTOs\Location;
use App\DTOs\WeatherReport;
use App\Exceptions\WeatherServiceException;
use App\Transformers\WeatherReportTransformer;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * WeatherAI (weather-ai.co) implementation of the weather contract.
 *
 * Responsibilities are deliberately narrow: resolve a city to coordinates
 * (delegated to the geocoder), call the provider over HTTP, hand the raw
 * payload to the transformer, and cache the result. All provider quirks stay
 * behind the {@see WeatherServiceInterface} boundary.
 */
final class WeatherAiService implements WeatherServiceInterface
{
    private const PROVIDER = 'weather-ai';

    public function __construct(
        private readonly Http $http,
        private readonly Cache $cache,
        private readonly GeocoderInterface $geocoder,
        private readonly WeatherReportTransformer $transformer,
        private readonly array $config,
    ) {}

    public function forCity(string $city): WeatherReport
    {
        return $this->forLocation($this->geocoder->geocode($city));
    }

    public function forLocation(Location $location): WeatherReport
    {
        $units = $this->config['defaults']['units'];

        $cacheKey = sprintf(
            'weather:%s:%s:%s:%d',
            round($location->coordinates->latitude, 3),
            round($location->coordinates->longitude, 3),
            $units,
            $this->config['defaults']['days'],
        );

        $payload = $this->cache->remember(
            $cacheKey,
            $this->config['cache']['weather_ttl'],
            fn (): array => $this->fetch($location),
        );

        return $this->transformer->toReport($location, $payload, $units);
    }

    /**
     * Fetch the weather payload, degrading gracefully when the AI summary is
     * the only thing that fails. The AI step is the provider's slowest and most
     * fragile (it can hang or 500); if a summary was requested and the call
     * fails, we retry once without it so the user still gets conditions and a
     * forecast rather than nothing.
     *
     * @return array<string, mixed>
     */
    private function fetch(Location $location): array
    {
        $wantsAi = (bool) $this->config['defaults']['ai_summary'];

        try {
            return $this->request($location, $wantsAi);
        } catch (WeatherServiceException $e) {
            if (! $wantsAi) {
                throw $e;
            }

            Log::info('Retrying weather request without AI summary', [
                'provider' => self::PROVIDER,
                'location' => $location->label(),
            ]);

            return $this->request($location, false);
        }
    }

    /**
     * Perform a single weather request and return its decoded payload.
     *
     * @return array<string, mixed>
     */
    private function request(Location $location, bool $ai): array
    {
        $provider = $this->config['provider'];

        try {
            $response = $this->http
                ->baseUrl($provider['base_url'])
                ->withToken($provider['key'])
                ->timeout($provider['timeout'])
                ->retry($provider['retries'], 200)
                ->acceptJson()
                ->get('/v1/weather', [
                    'lat' => $location->coordinates->latitude,
                    'lon' => $location->coordinates->longitude,
                    'days' => $this->config['defaults']['days'],
                    'units' => $this->config['defaults']['units'],
                    'lang' => $this->config['defaults']['lang'],
                    'ai' => $ai ? 'true' : 'false',
                ]);
        } catch (RequestException $e) {
            // Thrown by retry() once all attempts return an error response.
            $this->logFailure('error response', $location, ['ai' => $ai, 'status' => $e->response->status()]);

            throw WeatherServiceException::fromProvider(self::PROVIDER, $e->response->status());
        } catch (ConnectionException $e) {
            $this->logFailure('unreachable', $location, ['ai' => $ai, 'exception' => $e->getMessage()]);

            throw WeatherServiceException::unreachable(self::PROVIDER, $e);
        }

        if ($response->failed()) {
            $this->logFailure('error response', $location, ['ai' => $ai, 'status' => $response->status()]);

            throw WeatherServiceException::fromProvider(self::PROVIDER, $response->status());
        }

        try {
            $data = $response->json();
        } catch (Throwable $e) {
            $this->logFailure('malformed payload', $location, ['ai' => $ai, 'exception' => $e->getMessage()]);

            throw WeatherServiceException::malformed(self::PROVIDER);
        }

        if (! is_array($data)) {
            $this->logFailure('malformed payload', $location, ['ai' => $ai, 'type' => get_debug_type($data)]);

            throw WeatherServiceException::malformed(self::PROVIDER);
        }

        return $data;
    }

    /**
     * Record a provider failure with enough context to debug it, without
     * leaking the API key or full response body.
     *
     * @param  array<string, mixed>  $context
     */
    private function logFailure(string $reason, Location $location, array $context = []): void
    {
        Log::warning('Weather provider request failed', [
            'provider' => self::PROVIDER,
            'reason' => $reason,
            'location' => $location->label(),
            'coordinates' => $location->coordinates->toArray(),
            ...$context,
        ]);
    }
}
