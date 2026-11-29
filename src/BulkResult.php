<?php

declare(strict_types=1);

namespace NoCustPay;

use NoCustPay\Http\Attributes;

final class BulkResult
{
    private int $affected;

    private int $skipped;

    private function __construct(int $affected, int $skipped)
    {
        $this->affected = $affected;
        $this->skipped = $skipped;
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data, string $affectedKey): self
    {
        $attributes = Attributes::of($data);

        return new self($attributes->int($affectedKey), $attributes->int('skipped'));
    }

    public function affected(): int
    {
        return $this->affected;
    }

    public function skipped(): int
    {
        return $this->skipped;
    }
}
