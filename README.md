# Weather Dashboard

A Laravel web application that integrates with the [WeatherAI](https://weather-ai.co/docs)
API to deliver real-time weather and forecasts. Search any city and instantly
see current conditions — temperature, "feels like", humidity, wind, and
precipitation — alongside a multi-day forecast and an optional AI-generated
summary, through a clean, responsive interface.

The project is a focused demonstration of **clean Laravel architecture**:
interface-driven design, a service layer, immutable DTOs, dedicated
transformers, response caching, and graceful error handling.

---

## Key Features

- 🔎 **Search weather by city name** — typed place names are resolved to
  coordinates automatically.
- 🌡️ **Current conditions** — temperature, feels-like, humidity, wind,
  precipitation, and a text condition.
- 📅 **Multi-day forecast** — daily highs/lows and precipitation.
- 🤖 **AI summary** — a plain-language overview of the day, when the provider
  supplies one.
- ⚡ **Response caching** — weather and geocoding results are cached to cut
  latency and stay within provider quotas.
- 🛡️ **Graceful error handling & validation** — unknown cities, bad input, and
  provider outages all degrade to friendly messages, never stack traces.
- 📱 **Responsive UI** — a Tailwind CSS interface that works on phone and
  desktop.

---

## Technology Stack

| Layer        | Choice                                                            |
| ------------ | ----------------------------------------------------------------- |
| Framework    | Laravel 13 (PHP 8.3+)                                              |
| Weather data | [WeatherAI API](https://weather-ai.co/docs) (`/v1/weather`)       |
| Geocoding    | [Open-Meteo Geocoding](https://open-meteo.com) (free, no API key) |
| HTTP         | Laravel HTTP Client (with retries & timeouts)                     |
| Caching      | Laravel Cache (`file` by default; any store works)                |
| Views        | Blade + Tailwind CSS                                               |
| Tests        | PHPUnit with HTTP fakes                                            |

> **Why a geocoder?** WeatherAI is queried by latitude/longitude, not by city
> name. To support "search by city", names are first resolved to coordinates by
> a separate, swappable geocoding service. This also makes the service-layer
> pattern concrete: two single-responsibility services composed behind one
> contract.

---

## Architecture

The application follows a layered, dependency-inverted design. Each arrow points
toward an **abstraction**, never a concrete class.

```
        HTTP request
             │
             ▼
   ┌────────────────────┐      validates input
   │  WeatherController  │◄──── WeatherSearchRequest (FormRequest)
   └────────────────────┘
             │ depends on
             ▼
   ┌──────────────────────────┐
   │ WeatherServiceInterface   │  ◄── the only thing the controller knows
   └──────────────────────────┘
             ▲ bound in AppServiceProvider
             │
   ┌────────────────────┐     ┌─────────────────────┐
   │  WeatherAiService   │────►│  GeocoderInterface   │
   │  (weather-ai.co)    │     │   └ OpenMeteoGeocoder│
   └────────────────────┘     └─────────────────────┘
        │         │                     │
        │         │ caches              │ caches
        ▼         ▼                     ▼
   HTTP Client  Cache            Transformers ──► DTOs ──► Blade views
```

### Layers & responsibilities

| Layer            | Namespace          | Responsibility                                                                                                                          |
| ---------------- | ------------------ | -------------------------------------------------------------------------------------------------------------------------------------- |
| **Contracts**    | `App\Contracts`    | The interfaces the app programs against (`WeatherServiceInterface`, `GeocoderInterface`).                                               |
| **Services**     | `App\Services`     | Talk to providers over HTTP, orchestrate caching, raise domain exceptions.                                                             |
| **DTOs**         | `App\DTOs`         | Immutable `readonly` value objects passed between layers (`WeatherReport`, `Location`, `CurrentWeather`, `ForecastDay`, `Coordinates`).|
| **Transformers** | `App\Transformers` | Map raw provider JSON into DTOs — the only place that knows the provider's field names.                                                 |
| **Exceptions**   | `App\Exceptions`   | Domain errors carrying a user-safe message (`LocationNotFoundException`, `WeatherServiceException`).                                     |
| **HTTP**         | `App\Http`         | Thin controller + `FormRequest` validation. No business logic.                                                                          |
| **Views**        | `resources/views`  | Blade + Tailwind presentation only.                                                                                                     |

### Design principles applied

- **Dependency inversion** — the controller depends on `WeatherServiceInterface`,
  resolved by the container in `AppServiceProvider`. Swapping the weather or
  geocoding provider is a one-line binding change; nothing else moves.
- **Single responsibility** — fetching, transforming, caching, validating, and
  rendering each live in exactly one place.
- **Immutability** — every DTO is `final readonly`, so data can't be mutated
  as it flows from service → controller → view.
- **Separation of concerns** — provider-specific knowledge (URLs, headers,
  field names) is confined to the services and transformers. The transformer
  reads each value from a small list of likely keys, so harmless changes in the
  provider's JSON don't ripple through the app.
- **Fail gracefully** — services throw typed exceptions with a `userMessage`;
  the controller catches them and flashes a friendly validation error.

### Request lifecycle

1. `GET /weather?city=Nairobi` hits `WeatherController@search`.
2. `WeatherSearchRequest` validates the `city` field.
3. `WeatherAiService::forCity()` asks the `GeocoderInterface` to turn the name
   into a `Location` (cached ~24h).
4. The service calls WeatherAI `/v1/weather` with the coordinates (cached
   ~10min), with timeouts and retries.
5. `WeatherReportTransformer` maps the JSON into a `WeatherReport` DTO.
6. The Blade view renders current conditions, the forecast, and the AI summary.
7. Any `LocationNotFoundException` / `WeatherServiceException` is caught and
   shown as a friendly message.

---

## Directory Map

```
app/
├── Contracts/
│   ├── WeatherServiceInterface.php
│   └── GeocoderInterface.php
├── DTOs/
│   ├── Coordinates.php
│   ├── Location.php
│   ├── CurrentWeather.php
│   ├── ForecastDay.php
│   └── WeatherReport.php
├── Exceptions/
│   ├── WeatherServiceException.php
│   └── LocationNotFoundException.php
├── Http/
│   ├── Controllers/WeatherController.php
│   └── Requests/WeatherSearchRequest.php
├── Services/
│   ├── Weather/WeatherAiService.php
│   └── Geocoding/OpenMeteoGeocoder.php
├── Transformers/
│   ├── WeatherReportTransformer.php
│   └── GeocodingTransformer.php
└── Providers/AppServiceProvider.php   ← interface → implementation bindings

config/weather.php                      ← provider, geocoder, defaults, cache TTLs
resources/views/
├── layouts/app.blade.php
└── weather/
    ├── index.blade.php
    └── partials/report.blade.php
tests/
├── Feature/WeatherSearchTest.php
└── Unit/WeatherReportTransformerTest.php
```

---

## Getting Started

### Requirements

- PHP **8.3+**
- Composer
- A WeatherAI API key (`wai_…`) from the [WeatherAI dashboard](https://weather-ai.co)
- Node.js (only if you want to build assets with Vite — see below)

### Installation

```bash
# 1. Install PHP dependencies
composer install

# 2. Create your environment file and app key
cp .env.example .env
php artisan key:generate

# 3. Add your WeatherAI key to .env
#    WEATHER_API_KEY=wai_your_key_here

# 4. Serve the app
php artisan serve
```

Then open <http://localhost:8000> and search for a city.

> **No database required.** The dashboard is stateless and ships configured for
> the `file` cache and session drivers, so there's nothing to migrate.

### Front-end assets

The views load Tailwind via the Play CDN, so the UI renders out of the box with
no build step. A Vite + Tailwind v4 pipeline is also wired up if you prefer a
compiled bundle:

```bash
npm install
npm run build       # or: npm run dev
```

Then swap the CDN `<script>` in `resources/views/layouts/app.blade.php` for
`@vite(['resources/css/app.css', 'resources/js/app.js'])`.

---

## Configuration

All weather settings live in [`config/weather.php`](config/weather.php), driven
by environment variables:

| Variable                | Default                                   | Description                              |
| ----------------------- | ----------------------------------------- | ---------------------------------------- |
| `WEATHER_API_URL`       | `https://api.weather-ai.co`               | WeatherAI base URL                       |
| `WEATHER_API_KEY`       | _(none)_                                  | Your `wai_…` bearer token **(required)** |
| `WEATHER_API_TIMEOUT`   | `10`                                      | Request timeout (seconds)                |
| `WEATHER_API_RETRIES`   | `2`                                       | Retry attempts on failure                |
| `GEOCODER_API_URL`      | `https://geocoding-api.open-meteo.com/v1` | Open-Meteo geocoding base URL            |
| `WEATHER_UNITS`         | `metric`                                  | `metric` or `imperial`                   |
| `WEATHER_FORECAST_DAYS` | `7`                                       | Forecast length                          |
| `WEATHER_LANG`          | `en`                                      | Language for AI summaries                |
| `WEATHER_AI_SUMMARY`    | `true`                                    | Request the AI summary                   |
| `WEATHER_CACHE_TTL`     | `600`                                     | Weather cache lifetime (seconds)         |
| `GEOCODER_CACHE_TTL`    | `86400`                                   | Geocode cache lifetime (seconds)         |

---

## Testing

The suite uses Laravel's HTTP fakes, so **no real network calls** are made.
It covers the transformer's mapping logic and the full search flow — happy
path, validation, unknown city, provider failure, and cache behaviour.

```bash
php artisan test
```

```
Tests:    8 passed (41 assertions)
```

Coding style is enforced with [Pint](https://laravel.com/docs/pint):

```bash
./vendor/bin/pint
```

---

## Swapping Providers

Because the app depends on interfaces, replacing a provider touches one file.
For example, to use a different weather API:

1. Write a class implementing `App\Contracts\WeatherServiceInterface`.
2. Add a transformer that maps its payload into a `WeatherReport`.
3. Update the binding in `AppServiceProvider::register()`.

The controller, requests, DTOs, and views remain untouched.

---

## License

Released under the [MIT License](https://opensource.org/licenses/MIT).
