<?php

declare(strict_types=1);

namespace FirmeApi\Exceptions;

/**
 * Thrown when a network error occurs
 */
class NetworkException extends FirmeApiException
{
    public function __construct(string $message = 'Network request failed')
    {
        parent::__construct($message, 'NETWORK_ERROR', 0);
    }
}
