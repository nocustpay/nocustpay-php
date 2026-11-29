<?php

declare(strict_types=1);

namespace NoCustPay\Data;

final class ReportRangeData
{
    use HoldsFields;

    public static function make(): self
    {
        return new self();
    }

    public function from(string $date): self
    {
        return $this->with('from', $date);
    }

    public function to(string $date): self
    {
        return $this->with('to', $date);
    }

    public function withGranularity(string $granularity): self
    {
        return $this->with('granularity', $granularity);
    }
}
