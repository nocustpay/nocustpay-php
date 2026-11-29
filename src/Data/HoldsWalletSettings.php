<?php

declare(strict_types=1);

namespace NoCustPay\Data;

/**
 * @internal
 */
trait HoldsWalletSettings
{
    public function withLabel(?string $label): self
    {
        return $this->with('label', $label);
    }

    public function withFeePercent(string $feePercent): self
    {
        return $this->with('fee_percent', $feePercent);
    }

    public function withFeeFixed(string $feeFixed): self
    {
        return $this->with('fee_fixed', $feeFixed);
    }

    public function withUnderpaymentTolerance(string $tolerance): self
    {
        return $this->with('underpayment_tolerance', $tolerance);
    }

    public function inactive(): self
    {
        return $this->with('active', false);
    }
}
