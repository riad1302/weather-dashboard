<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTOs\Location;
use App\Exceptions\LocationNotFoundException;
use App\Exceptions\WeatherServiceException;

/**
 * Resolves a free-text place name (e.g. "Nairobi") into a concrete Location
 * with coordinates. Implementations may be swapped via the service container.
 */
interface GeocoderInterface
{
    /**
     * @throws LocationNotFoundException When no place matches the query.
     * @throws WeatherServiceException When the geocoding provider fails.
     */
    public function geocode(string $city): Location;
}
