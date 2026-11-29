<?php

declare(strict_types=1);

namespace NoCustPay\Exception;

final class RateLimited extends NoCustPayException
{
    private ?int $retryAfter;

    public function __construct(string $message, ?int $retryAfter = null)
    {
        parent::__construct($message, 429);
        $this->retryAfter = $retryAfter;
    }

    public function retryAfter(): ?int
    {
        return $this->retryAfter;
    }
}
