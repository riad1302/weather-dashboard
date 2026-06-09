<?php

declare(strict_types=1);

namespace App\Transformers;

use App\DTOs\CurrentWeather;
use App\DTOs\ForecastDay;
use App\DTOs\Location;
use App\DTOs\WeatherReport;
use Illuminate\Support\Arr;

/**
 * Maps a raw WeatherAI ("/v1/weather") payload into the application's
 * {@see WeatherReport} DTO graph.
 *
 * The provider documents the *fields* it returns (temperature, humidity, wind
 * speed, precipitation, an AI summary and a multi-day forecast) but not an
 * exact JSON schema. To stay resilient to harmless naming differences, each
 * value is read from a short list of likely keys via {@see firstOf()}.
 */
final class WeatherReportTransformer
{
    public function toReport(Location $location, array $payload, string $units): WeatherReport
    {
        return new WeatherReport(
            location: $location,
            current: $this->current($payload, $units),
            forecast: $this->forecast($payload, $units),
            summary: $this->firstOf($payload, ['ai_summary', 'summary', 'ai.summary']),
        );
    }

    private function current(array $payload, string $units): CurrentWeather
    {
        $current = Arr::get($payload, 'current', $payload);

        return new CurrentWeather(
            temperature: (float) ($this->firstOf($current, ['temperature', 'temp', 'temp_c', 'temperature_2m']) ?? 0),
            feelsLike: $this->floatOrNull($this->firstOf($current, ['feels_like', 'apparent_temperature', 'feelslike_c'])),
            humidity: (int) ($this->firstOf($current, ['humidity', 'relative_humidity', 'humidity_2m']) ?? 0),
            windSpeed: (float) ($this->firstOf($current, ['wind_speed', 'wind_kph', 'windspeed', 'wind_speed_10m']) ?? 0),
            precipitation: (float) ($this->firstOf($current, ['precipitation', 'precip', 'precip_mm', 'rain']) ?? 0),
            condition: $this->stringOrNull($this->firstOf($current, ['condition', 'description', 'weather', 'summary'])),
            units: $units,
            observedAt: $this->stringOrNull($this->firstOf($current, ['observed_at', 'time', 'last_updated', 'timestamp'])),
        );
    }

    /**
     * @return list<ForecastDay>
     */
    private function forecast(array $payload, string $units): array
    {
        $days = $this->firstOf($payload, ['daily', 'forecast', 'forecast.daily', 'days']);

        if (! is_array($days)) {
            return [];
        }

        return array_values(array_map(
            fn (array $day): ForecastDay => new ForecastDay(
                date: (string) ($this->firstOf($day, ['date', 'day', 'time', 'valid_date']) ?? ''),
                temperatureMax: (float) ($this->firstOf($day, ['temp_max', 'temperature_max', 'maxtemp_c', 'high']) ?? 0),
                temperatureMin: (float) ($this->firstOf($day, ['temp_min', 'temperature_min', 'mintemp_c', 'low']) ?? 0),
                precipitation: (float) ($this->firstOf($day, ['precipitation', 'precip', 'precip_mm', 'rain']) ?? 0),
                condition: $this->stringOrNull($this->firstOf($day, ['condition', 'description', 'weather', 'summary'])),
                units: $units,
            ),
            array_filter($days, 'is_array'),
        ));
    }

    /**
     * Return the first non-null value found among the candidate keys. Dot
     * notation is supported so nested payloads resolve transparently.
     *
     * @param  array<string, mixed>  $data
     * @param  list<string>  $keys
     */
    private function firstOf(array $data, array $keys): mixed
    {
        foreach ($keys as $key) {
            $value = Arr::get($data, $key);

            if ($value !== null) {
                return $value;
            }
        }

        return null;
    }

    private function floatOrNull(mixed $value): ?float
    {
        return $value === null ? null : (float) $value;
    }

    private function stringOrNull(mixed $value): ?string
    {
        return $value === null ? null : (string) $value;
    }
}
