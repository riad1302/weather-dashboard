<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\DTOs\Coordinates;
use App\DTOs\Location;
use App\Transformers\WeatherReportTransformer;
use PHPUnit\Framework\TestCase;

class WeatherReportTransformerTest extends TestCase
{
    private function location(): Location
    {
        return new Location(
            name: 'Nairobi',
            coordinates: new Coordinates(-1.2921, 36.8219),
            country: 'Kenya',
            countryCode: 'KE',
            admin: 'Nairobi County',
            timezone: 'Africa/Nairobi',
        );
    }

    public function test_it_maps_current_conditions_and_forecast(): void
    {
        $payload = [
            'current' => [
                'temperature' => 24.6,
                'feels_like' => 25.1,
                'humidity' => 60,
                'wind_speed' => 12.0,
                'precipitation' => 0.4,
                'condition' => 'Partly cloudy',
                'time' => '2026-06-04T09:00:00Z',
            ],
            'daily' => [
                ['date' => '2026-06-04', 'temp_max' => 26, 'temp_min' => 15, 'precipitation' => 1.2, 'condition' => 'Showers'],
                ['date' => '2026-06-05', 'temp_max' => 27, 'temp_min' => 16, 'precipitation' => 0.0, 'condition' => 'Sunny'],
            ],
            'ai_summary' => 'Mild with passing showers.',
        ];

        $report = (new WeatherReportTransformer)->toReport($this->location(), $payload, 'metric');

        $this->assertSame('Nairobi, Nairobi County, Kenya', $report->location->label());
        $this->assertSame(24.6, $report->current->temperature);
        $this->assertSame(25.1, $report->current->feelsLike);
        $this->assertSame(60, $report->current->humidity);
        $this->assertSame('Partly cloudy', $report->current->condition);
        $this->assertSame('°C', $report->current->temperatureUnit());
        $this->assertSame('Mild with passing showers.', $report->summary);
        $this->assertCount(2, $report->forecast);
        $this->assertSame('2026-06-05', $report->forecast[1]->date);
        $this->assertSame(27.0, $report->forecast[1]->temperatureMax);
    }

    public function test_it_reads_alternative_field_names(): void
    {
        // A provider variant: flat payload, imperial-style keys, no forecast.
        $payload = [
            'temp' => 70,
            'relative_humidity' => 55,
            'wind_kph' => 8,
            'precip' => 0,
            'description' => 'Clear',
        ];

        $report = (new WeatherReportTransformer)->toReport($this->location(), $payload, 'imperial');

        $this->assertSame(70.0, $report->current->temperature);
        $this->assertSame(55, $report->current->humidity);
        $this->assertSame('Clear', $report->current->condition);
        $this->assertSame('°F', $report->current->temperatureUnit());
        $this->assertSame('mph', $report->current->windUnit());
        $this->assertNull($report->summary);
        $this->assertSame([], $report->forecast);
    }
}
