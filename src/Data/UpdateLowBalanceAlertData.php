<?php

declare(strict_types=1);

namespace NoCustPay\Data;

final class UpdateLowBalanceAlertData
{
    use HoldsFields;

    public static function make(): self
    {
        return new self();
    }

    public function withThreshold(string $threshold): self
    {
        return $this->with('threshold', $threshold);
    }

    public function enable(): self
    {
        return $this->with('enabled', true);
    }

    public function disable(): self
    {
        return $this->with('enabled', false);
    }
}
