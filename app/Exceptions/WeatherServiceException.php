<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Thrown when an upstream provider (weather or geocoding) is unreachable,
 * misbehaves, or returns an unusable payload. Carries a user-safe message
 * separate from the technical exception message.
 */
class WeatherServiceException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $userMessage = 'We could not retrieve weather data right now. Please try again shortly.',
        int $code = 0,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $code, $previous);
    }

    public static function fromProvider(string $provider, int $status): self
    {
        return new self(
            message: "Provider [{$provider}] responded with HTTP {$status}.",
            code: $status,
        );
    }

    public static function unreachable(string $provider, ?Throwable $previous = null): self
    {
        return new self(
            message: "Provider [{$provider}] is unreachable.",
            previous: $previous,
        );
    }

    public static function malformed(string $provider): self
    {
        return new self(
            message: "Provider [{$provider}] returned a payload that could not be parsed.",
        );
    }
}
