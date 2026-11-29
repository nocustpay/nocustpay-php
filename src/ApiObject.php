<?php

declare(strict_types=1);

namespace NoCustPay;

use ArrayAccess;
use LogicException;

/**
 * @implements ArrayAccess<array-key, mixed>
 */
final class ApiObject implements ArrayAccess
{
    /** @var array<mixed> */
    private array $data;

    /**
     * @param array<mixed> $data
     */
    private function __construct(array $data)
    {
        $this->data = $data;
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self($data);
    }

    /**
     * @param mixed $default
     * @return mixed
     */
    public function get(string $dotPath, $default = null)
    {
        $value = $this->data;
        foreach (explode('.', $dotPath) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }

            $value = $value[$segment];
        }

        return $value;
    }

    /**
     * @return array<mixed>
     */
    public function toArray(): array
    {
        return $this->data;
    }

    /**
     * @param mixed $offset
     */
    public function offsetExists($offset): bool
    {
        return (is_int($offset) || is_string($offset)) && isset($this->data[$offset]);
    }

    /**
     * @param mixed $offset
     * @return mixed
     */
    #[\ReturnTypeWillChange]
    public function offsetGet($offset)
    {
        if (!is_int($offset) && !is_string($offset)) {
            return null;
        }

        return $this->data[$offset] ?? null;
    }

    /**
     * @param mixed $offset
     * @param mixed $value
     */
    public function offsetSet($offset, $value): void
    {
        throw new LogicException('An API object is read-only.');
    }

    /**
     * @param mixed $offset
     */
    public function offsetUnset($offset): void
    {
        throw new LogicException('An API object is read-only.');
    }
}
