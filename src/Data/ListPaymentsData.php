<?php

declare(strict_types=1);

namespace NoCustPay\Data;

final class ListPaymentsData
{
    use HoldsFields;

    public static function make(): self
    {
        return new self();
    }

    public function withSearch(string $search): self
    {
        return $this->with('search', $search);
    }

    public function withStatuses(string ...$statuses): self
    {
        return $this->with('status', $statuses);
    }

    public function withNetwork(string $network): self
    {
        return $this->with('network', $network);
    }

    public function withCoin(string $coin): self
    {
        return $this->with('coin', $coin);
    }

    public function onlyNeedingReview(): self
    {
        return $this->with('needs_review', true);
    }

    public function withCursor(string $cursor): self
    {
        return $this->with('cursor', $cursor);
    }
}
