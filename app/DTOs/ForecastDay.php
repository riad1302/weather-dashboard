<?php

declare(strict_types=1);

namespace App\DTOs;

/**
 * A single day in a multi-day forecast.
 */
final readonly class ForecastDay
{
    public function __construct(
        public string $date,
        public float $temperatureMax,
        public float $temperatureMin,
        public float $precipitation,
        public ?string $condition,
        public string $units,
    ) {}

    public function temperatureUnit(): string
    {
        return $this->units === 'imperial' ? '°F' : '°C';
    }

    public function toArray(): array
    {
        return [
            'date' => $this->date,
            'temperature_max' => $this->temperatureMax,
            'temperature_min' => $this->temperatureMin,
            'precipitation' => $this->precipitation,
            'condition' => $this->condition,
            'units' => $this->units,
        ];
    }
}
