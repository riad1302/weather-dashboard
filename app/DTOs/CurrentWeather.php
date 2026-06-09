<?php

declare(strict_types=1);

namespace App\DTOs;

/**
 * Present-moment conditions for a location, normalised from the provider
 * payload into a stable shape the views can rely on.
 */
final readonly class CurrentWeather
{
    public function __construct(
        public float $temperature,
        public ?float $feelsLike,
        public int $humidity,
        public float $windSpeed,
        public float $precipitation,
        public ?string $condition,
        public string $units,
        public ?string $observedAt = null,
    ) {}

    public function temperatureUnit(): string
    {
        return $this->units === 'imperial' ? '°F' : '°C';
    }

    public function windUnit(): string
    {
        return $this->units === 'imperial' ? 'mph' : 'km/h';
    }

    public function toArray(): array
    {
        return [
            'temperature' => $this->temperature,
            'feels_like' => $this->feelsLike,
            'humidity' => $this->humidity,
            'wind_speed' => $this->windSpeed,
            'precipitation' => $this->precipitation,
            'condition' => $this->condition,
            'units' => $this->units,
            'observed_at' => $this->observedAt,
        ];
    }
}
