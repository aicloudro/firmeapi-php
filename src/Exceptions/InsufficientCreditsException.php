<?php

declare(strict_types=1);

namespace FirmeApi\Exceptions;

/**
 * Thrown when credits are exhausted
 */
class InsufficientCreditsException extends FirmeApiException
{
    private int $availableCredits;
    private int $requiredCredits;

    public function __construct(
        string $message,
        string $errorCode = 'CREDITS_EXHAUSTED',
        int $availableCredits = 0,
        int $requiredCredits = 1
    ) {
        parent::__construct($message, $errorCode, 403);
        $this->availableCredits = $availableCredits;
        $this->requiredCredits = $requiredCredits;
    }

    public function getAvailableCredits(): int
    {
        return $this->availableCredits;
    }

    public function getRequiredCredits(): int
    {
        return $this->requiredCredits;
    }
}
