<?php

declare(strict_types=1);

namespace NoCustPay\Http;

/**
 * @internal
 */
final class Attributes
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
    public static function of(array $data): self
    {
        return new self($data);
    }

    /**
     * @param mixed $value
     * @return list<array<mixed>>
     */
    public static function arraysIn($value): array
    {
        $arrays = [];
        foreach (is_array($value) ? $value : [] as $item) {
            if (is_array($item)) {
                $arrays[] = $item;
            }
        }

        return $arrays;
    }

    public function string(string $key): string
    {
        return $this->nullableString($key) ?? '';
    }

    public function nullableString(string $key): ?string
    {
        $value = $this->data[$key] ?? null;

        return is_scalar($value) ? (string) $value : null;
    }

    public function int(string $key): int
    {
        return $this->nullableInt($key) ?? 0;
    }

    public function nullableInt(string $key): ?int
    {
        $value = $this->data[$key] ?? null;

        return is_numeric($value) ? (int) $value : null;
    }

    public function bool(string $key): bool
    {
        return $this->nullableBool($key) ?? false;
    }

    public function nullableBool(string $key): ?bool
    {
        $value = $this->data[$key] ?? null;

        return is_bool($value) ? $value : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function map(string $key): array
    {
        $map = [];
        foreach ($this->nullableArray($key) ?? [] as $name => $value) {
            $map[(string) $name] = $value;
        }

        return $map;
    }

    /**
     * @return array<mixed>|null
     */
    public function nullableArray(string $key): ?array
    {
        $value = $this->data[$key] ?? null;

        return is_array($value) ? $value : null;
    }

    /**
     * @return list<array<mixed>>
     */
    public function arrays(string $key): array
    {
        return self::arraysIn($this->data[$key] ?? null);
    }

    /**
     * @return list<string>
     */
    public function strings(string $key): array
    {
        $strings = [];
        foreach ($this->nullableArray($key) ?? [] as $value) {
            if (is_string($value)) {
                $strings[] = $value;
            }
        }

        return $strings;
    }
}
