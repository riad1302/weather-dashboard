<?php

declare(strict_types=1);

namespace App\DTOs;

/**
 * An immutable latitude/longitude pair used to query the weather provider.
 */
final readonly class Coordinates
{
    public function __construct(
        public float $latitude,
        public float $longitude,
    ) {}

    /**
     * @return array{lat: float, lon: float}
     */
    public function toArray(): array
    {
        return [
            'lat' => $this->latitude,
            'lon' => $this->longitude,
        ];
    }
}
