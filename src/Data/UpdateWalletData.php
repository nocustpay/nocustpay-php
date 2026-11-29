<?php

declare(strict_types=1);

namespace NoCustPay\Data;

final class UpdateWalletData
{
    use HoldsFields;
    use HoldsWalletSettings;

    public static function make(): self
    {
        return new self();
    }

    public function withAssets(string ...$assets): self
    {
        return $this->with('assets', array_values($assets));
    }

    public function active(): self
    {
        return $this->with('active', true);
    }
}
