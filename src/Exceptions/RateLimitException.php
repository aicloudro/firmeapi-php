<?php

declare(strict_types=1);

namespace FirmeApi\Exceptions;

/**
 * Thrown when rate limit is exceeded
 */
class RateLimitException extends FirmeApiException
{
    private int $retryAfter;
    private int $currentUsage;
    private int $limit;

    public function __construct(
        string $message,
        string $errorCode = 'RATE_LIMIT_EXCEEDED',
        int $retryAfter = 1,
        int $currentUsage = 0,
        int $limit = 0
    ) {
        parent::__construct($message, $errorCode, 429);
        $this->retryAfter = $retryAfter;
        $this->currentUsage = $currentUsage;
        $this->limit = $limit;
    }

    public function getRetryAfter(): int
    {
        return $this->retryAfter;
    }

    public function getCurrentUsage(): int
    {
        return $this->currentUsage;
    }

    public function getLimit(): int
    {
        return $this->limit;
    }
}
