<?php

declare(strict_types=1);

namespace NoCustPay\Data;

/**
 * @internal
 */
trait HoldsFields
{
    /** @var array<string, mixed> */
    private array $fields;

    /**
     * @param array<string, mixed> $fields
     */
    private function __construct(array $fields = [])
    {
        $this->fields = $fields;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->fields;
    }

    /**
     * @param mixed $value
     */
    private function with(string $key, $value): self
    {
        $copy = clone $this;
        $copy->fields[$key] = $value;

        return $copy;
    }
}
