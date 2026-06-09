<?php

declare(strict_types=1);

namespace App\DTOs;

/**
 * The aggregate the application works with: a location, its current
 * conditions, a forecast, and an optional AI-generated summary. This is the
 * single object passed from the service layer to the controller and views.
 */
final readonly class WeatherReport
{
    /**
     * @param  list<ForecastDay>  $forecast
     */
    public function __construct(
        public Location $location,
        public CurrentWeather $current,
        public array $forecast,
        public ?string $summary = null,
    ) {}

    public function toArray(): array
    {
        return [
            'location' => $this->location->toArray(),
            'current' => $this->current->toArray(),
            'forecast' => array_map(
                static fn (ForecastDay $day): array => $day->toArray(),
                $this->forecast,
            ),
            'summary' => $this->summary,
        ];
    }
}
