<?php

declare(strict_types=1);

namespace FirmeApi\Exceptions;

/**
 * Thrown when request validation fails
 */
class ValidationException extends FirmeApiException
{
    public function __construct(string $message, string $errorCode = 'VALIDATION_ERROR')
    {
        parent::__construct($message, $errorCode, 400);
    }
}
