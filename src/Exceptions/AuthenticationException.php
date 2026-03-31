<?php

declare(strict_types=1);

namespace FirmeApi\Exceptions;

/**
 * Thrown when authentication fails (invalid or missing API key)
 */
class AuthenticationException extends FirmeApiException
{
    public function __construct(string $message, string $errorCode = 'AUTH_ERROR')
    {
        parent::__construct($message, $errorCode, 401);
    }
}
