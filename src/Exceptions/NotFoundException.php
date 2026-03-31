<?php

declare(strict_types=1);

namespace FirmeApi\Exceptions;

/**
 * Thrown when a resource is not found
 */
class NotFoundException extends FirmeApiException
{
    public function __construct(string $message, string $errorCode = 'NOT_FOUND')
    {
        parent::__construct($message, $errorCode, 404);
    }
}
