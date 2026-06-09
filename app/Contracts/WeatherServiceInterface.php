<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTOs\Location;
use App\DTOs\WeatherReport;
use App\Exceptions\LocationNotFoundException;
use App\Exceptions\WeatherServiceException;

/**
 * The application-facing weather contract. Controllers depend on this
 * abstraction, never on a concrete HTTP client or provider.
 */
interface WeatherServiceInterface
{
    /**
     * Resolve a city name and return its full weather report.
     *
     * @throws LocationNotFoundException When the city cannot be resolved.
     * @throws WeatherServiceException When the weather provider fails.
     */
    public function forCity(string $city): WeatherReport;

    /**
     * Return a weather report for an already-resolved location.
     *
     * @throws WeatherServiceException When the weather provider fails.
     */
    public function forLocation(Location $location): WeatherReport;
}
