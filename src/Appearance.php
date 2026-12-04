<?php

declare(strict_types=1);

namespace NoCustPay;

use NoCustPay\Http\Attributes;

final class Appearance
{
    private const COLOR_SUFFIX = '_color';

    /** @var array<string, mixed> */
    private array $data;

    private Attributes $attributes;

    /**
     * @param array<string, mixed> $data
     */
    private function __construct(array $data)
    {
        $this->data = $data;
        $this->attributes = Attributes::of($data);
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $fields = [];
        foreach ($data as $key => $value) {
            $fields[(string) $key] = $value;
        }

        return new self($fields);
    }

    public function color(string $key): string
    {
        return $this->attributes->string($key);
    }

    /**
     * @return array<string, string>
     */
    public function colors(): array
    {
        $colors = [];
        foreach ($this->data as $key => $value) {
            if (is_string($value) && substr($key, -strlen(self::COLOR_SUFFIX)) === self::COLOR_SUFFIX) {
                $colors[$key] = $value;
            }
        }

        return $colors;
    }

    public function cornerStyle(): string
    {
        return $this->attributes->string('corner_style');
    }

    public function font(): string
    {
        return $this->attributes->string('font');
    }

    public function glow(): bool
    {
        return $this->attributes->bool('glow');
    }

    public function defaults(): self
    {
        return self::fromArray($this->attributes->map('defaults'));
    }
}
