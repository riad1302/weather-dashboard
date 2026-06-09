<?php

declare(strict_types=1);

namespace App\Transformers;

use App\DTOs\Coordinates;
use App\DTOs\Location;

/**
 * Maps an Open-Meteo geocoding result into a {@see Location} DTO.
 *
 * Expected element shape (https://open-meteo.com/en/docs/geocoding-api):
 *   { "name": "Nairobi", "latitude": -1.28, "longitude": 36.81,
 *     "country": "Kenya", "country_code": "KE", "admin1": "Nairobi County",
 *     "timezone": "Africa/Nairobi" }
 */
final class GeocodingTransformer
{
    /**
     * @param  array<string, mixed>  $result
     */
    public function toLocation(array $result): Location
    {
        return new Location(
            name: (string) ($result['name'] ?? 'Unknown'),
            coordinates: new Coordinates(
                latitude: (float) ($result['latitude'] ?? 0),
                longitude: (float) ($result['longitude'] ?? 0),
            ),
            country: isset($result['country']) ? (string) $result['country'] : null,
            countryCode: isset($result['country_code']) ? (string) $result['country_code'] : null,
            admin: isset($result['admin1']) ? (string) $result['admin1'] : null,
            timezone: isset($result['timezone']) ? (string) $result['timezone'] : null,
        );
    }
}
