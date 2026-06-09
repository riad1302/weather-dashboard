<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Contracts\WeatherServiceInterface;
use App\Exceptions\LocationNotFoundException;
use App\Exceptions\WeatherServiceException;
use App\Http\Requests\WeatherSearchRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Thin HTTP layer: it validates input, delegates to the weather service, and
 * renders the result. It contains no provider or transformation logic.
 */
class WeatherController extends Controller
{
    public function __construct(
        private readonly WeatherServiceInterface $weather,
    ) {}

    /**
     * Show the search page (optionally pre-filled by a previous search).
     */
    public function index(): View
    {
        return view('weather.index', [
            'report' => null,
            'city' => old('city'),
        ]);
    }

    /**
     * Handle a city search and render its weather report.
     */
    public function search(WeatherSearchRequest $request): View|RedirectResponse
    {
        $city = $request->city();

        // The service layer logs the technical detail at the point of failure;
        // here we only translate the typed exception into a friendly message.
        try {
            $report = $this->weather->forCity($city);
        } catch (LocationNotFoundException $e) {
            return back()->withInput()->withErrors(['city' => $e->userMessage]);
        } catch (WeatherServiceException $e) {
            return back()->withInput()->withErrors(['city' => $e->userMessage]);
        }

        return view('weather.index', [
            'report' => $report,
            'city' => $city,
        ]);
    }
}
