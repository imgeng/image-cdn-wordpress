<?php

declare(strict_types=1);

namespace ImageEngine\PhpSdk\Exception;

use Exception;
use Throwable;

/**
 * An API call answered with an HTTP error status (4xx or 5xx).
 * The message is the server's error message, or one written for the user.
 */
final class ApiException extends Exception
{
    private int $statusCode;

    public function __construct(string $message, int $statusCode, ?Throwable $previous = null)
    {
        parent::__construct($message, $statusCode, $previous);
        $this->statusCode = $statusCode;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
}
