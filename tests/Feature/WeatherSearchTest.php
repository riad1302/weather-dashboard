<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class WeatherSearchTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('weather.provider.key', 'wai_test_key');
    }

    private function fakeProviders(): void
    {
        Http::fake([
            'geocoding-api.open-meteo.com/*' => Http::response([
                'results' => [[
                    'name' => 'Nairobi',
                    'latitude' => -1.2921,
                    'longitude' => 36.8219,
                    'country' => 'Kenya',
                    'country_code' => 'KE',
                    'admin1' => 'Nairobi County',
                    'timezone' => 'Africa/Nairobi',
                ]],
            ]),
            'api.weather-ai.co/*' => Http::response([
                'current' => [
                    'temperature' => 23.0,
                    'humidity' => 58,
                    'wind_speed' => 11.0,
                    'precipitation' => 0.0,
                    'condition' => 'Sunny',
                ],
                'daily' => [
                    ['date' => '2026-06-04', 'temp_max' => 25, 'temp_min' => 14, 'precipitation' => 0.0, 'condition' => 'Sunny'],
                ],
                'ai_summary' => 'A bright, calm day.',
            ]),
        ]);
    }

    public function test_home_page_renders_search_form(): void
    {
        $this->get(route('weather.index'))
            ->assertOk()
            ->assertSee('Weather Dashboard')
            ->assertSee('name="city"', false);
    }

    public function test_it_shows_a_weather_report_for_a_valid_city(): void
    {
        $this->fakeProviders();

        $this->get(route('weather.search', ['city' => 'Nairobi']))
            ->assertOk()
            ->assertSee('Nairobi, Nairobi County, Kenya')
            ->assertSee('Sunny')
            ->assertSee('A bright, calm day.')
            ->assertSee('58%');
    }

    public function test_it_validates_the_city_input(): void
    {
        $this->get(route('weather.search', ['city' => 'a']))
            ->assertRedirectToRoute('weather.index')
            ->assertSessionHasErrors('city');

        Http::assertNothingSent();
    }

    public function test_it_handles_an_unknown_city_gracefully(): void
    {
        Http::fake([
            'geocoding-api.open-meteo.com/*' => Http::response(['results' => []]),
        ]);

        $this->from(route('weather.index'))
            ->get(route('weather.search', ['city' => 'Zzxqville']))
            ->assertRedirect(route('weather.index'))
            ->assertSessionHasErrors('city');
    }

    public function test_it_handles_a_provider_failure_gracefully(): void
    {
        Http::fake([
            'geocoding-api.open-meteo.com/*' => Http::response([
                'results' => [['name' => 'Nairobi', 'latitude' => -1.29, 'longitude' => 36.82]],
            ]),
            'api.weather-ai.co/*' => Http::response([], 503),
        ]);

        $this->from(route('weather.index'))
            ->get(route('weather.search', ['city' => 'Nairobi']))
            ->assertRedirect(route('weather.index'))
            ->assertSessionHasErrors('city');
    }

    public function test_it_falls_back_to_a_no_ai_request_when_the_ai_summary_fails(): void
    {
        config()->set('weather.defaults.ai_summary', true);

        // Every ai=true attempt 500s (the provider's AI step is broken); the
        // no-AI request succeeds.
        Http::fake(function ($request) {
            if (str_contains($request->url(), 'geocoding-api.open-meteo.com')) {
                return Http::response(['results' => [['name' => 'Dhaka', 'latitude' => 23.71, 'longitude' => 90.40]]]);
            }

            if (str_contains($request->url(), 'ai=true')) {
                return Http::response([], 500);
            }

            return Http::response([
                'current' => ['temperature' => 31.0, 'humidity' => 70, 'wind_speed' => 9.0, 'precipitation' => 0.0, 'condition' => 'Hazy'],
                'daily' => [['date' => '2026-06-04', 'temp_max' => 33, 'temp_min' => 26, 'precipitation' => 0.0, 'condition' => 'Hazy']],
            ]);
        });

        $this->get(route('weather.search', ['city' => 'Dhaka']))
            ->assertOk()
            ->assertSee('Dhaka')
            ->assertSee('Hazy')
            ->assertDontSee('AI summary');

        // Exactly two provider calls: the failed ai=true and the no-AI retry.
        Http::assertSent(fn ($request) => str_contains($request->url(), 'ai=true'));
        Http::assertSent(fn ($request) => str_contains($request->url(), 'ai=false'));
    }

    public function test_a_provider_failure_is_logged(): void
    {
        Log::spy();

        // Disable the AI fallback so this test exercises a single request path.
        config()->set('weather.defaults.ai_summary', false);

        Http::fake([
            'geocoding-api.open-meteo.com/*' => Http::response([
                'results' => [['name' => 'Nairobi', 'latitude' => -1.29, 'longitude' => 36.82]],
            ]),
            'api.weather-ai.co/*' => Http::response([], 503),
        ]);

        $this->get(route('weather.search', ['city' => 'Nairobi']));

        Log::shouldHaveReceived('warning')
            ->withArgs(fn (string $message, array $context = []): bool => $message === 'Weather provider request failed'
                && ($context['status'] ?? null) === 503
            )
            ->once();
    }

    public function test_weather_responses_are_cached(): void
    {
        $this->fakeProviders();

        $this->get(route('weather.search', ['city' => 'Nairobi']))->assertOk();
        $this->get(route('weather.search', ['city' => 'Nairobi']))->assertOk();

        // Geocode + weather are each fetched once; the second search is served
        // entirely from cache.
        Http::assertSentCount(2);
    }
}
