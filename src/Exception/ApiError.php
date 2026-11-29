<?php

declare(strict_types=1);

namespace NoCustPay\Exception;

final class ApiError extends NoCustPayException
{
    private int $status;

    public function __construct(string $message, int $status)
    {
        parent::__construct($message, $status);
        $this->status = $status;
    }

    public function status(): int
    {
        return $this->status;
    }
}
