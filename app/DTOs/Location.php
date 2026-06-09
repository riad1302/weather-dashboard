<?php

declare(strict_types=1);

namespace App\DTOs;

/**
 * A resolved place: a human-readable name plus the coordinates and timezone
 * needed to fetch and present its weather.
 */
final readonly class Location
{
    public function __construct(
        public string $name,
        public Coordinates $coordinates,
        public ?string $country = null,
        public ?string $countryCode = null,
        public ?string $admin = null,
        public ?string $timezone = null,
    ) {}

    /**
     * A display label such as "Nairobi, Nairobi County, Kenya".
     */
    public function label(): string
    {
        return collect([$this->name, $this->admin, $this->country])
            ->filter()
            ->unique()
            ->implode(', ');
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'country' => $this->country,
            'country_code' => $this->countryCode,
            'admin' => $this->admin,
            'timezone' => $this->timezone,
            'coordinates' => $this->coordinates->toArray(),
            'label' => $this->label(),
        ];
    }
}
