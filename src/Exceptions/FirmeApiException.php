<?php

declare(strict_types=1);

namespace FirmeApi\Exceptions;

use Exception;

/**
 * Base exception class for all FirmeAPI errors
 */
class FirmeApiException extends Exception
{
    protected string $errorCode;
    protected int $statusCode;

    public function __construct(string $message, string $errorCode = 'UNKNOWN_ERROR', int $statusCode = 500)
    {
        parent::__construct($message);
        $this->errorCode = $errorCode;
        $this->statusCode = $statusCode;
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
}
