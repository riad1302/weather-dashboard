<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the city search input before it reaches the controller.
 */
class WeatherSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'city' => ['required', 'string', 'min:2', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'city.required' => 'Please enter a city name to search.',
            'city.min' => 'A city name needs at least 2 characters.',
        ];
    }

    public function city(): string
    {
        return trim((string) $this->validated('city'));
    }
}
