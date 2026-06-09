<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when a searched city name cannot be resolved to a location.
 */
class LocationNotFoundException extends RuntimeException
{
    public readonly string $userMessage;

    public function __construct(public readonly string $query)
    {
        $this->userMessage = "We couldn't find a place called \"{$query}\". Check the spelling and try again.";

        parent::__construct("No location found for query [{$query}].");
    }
}
