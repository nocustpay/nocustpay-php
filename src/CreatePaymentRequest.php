<?php

declare(strict_types=1);

namespace NoCustPay;

final class CreatePaymentRequest
{
    private const DESCRIPTION_LIMIT = 255;

    /** @var string */
    private $name;

    /** @var string */
    private $email;

    /** @var string */
    private $amount;

    /** @var string */
    private $currency;

    /** @var array<string, mixed> */
    private $optional = [];

    /**
     * @param string|int|float $amount
     */
    public function __construct(string $name, string $email, $amount, string $currency)
    {
        $this->name = $name;
        $this->email = $email;
        $this->amount = Amount::format($amount, $currency);
        $this->currency = strtoupper($currency);
    }

    public function withDescription(string $description): self
    {
        return $this->with('description', $this->cut($description));
    }

    public function withSuccessUrl(string $url): self
    {
        return $this->with('success_url', $url);
    }

    public function withCancelUrl(string $url): self
    {
        return $this->with('cancel_url', $url);
    }

    public function withWebhookUrl(string $url): self
    {
        return $this->with('webhook_url', $url);
    }

    /**
     * @param array<string, string|int> $metadata
     */
    public function withMetadata(array $metadata): self
    {
        $copy = clone $this;
        $copy->optional['metadata'] = $metadata;

        return $copy;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'email' => $this->email,
            'amount' => $this->amount,
            'currency' => $this->currency,
        ] + $this->optional;
    }

    private function with(string $key, string $value): self
    {
        $copy = clone $this;
        $copy->optional[$key] = $value;

        return $copy;
    }

    private function cut(string $text): string
    {
        if (function_exists('mb_substr')) {
            return mb_substr($text, 0, self::DESCRIPTION_LIMIT, 'UTF-8');
        }

        preg_match('/^.{0,' . self::DESCRIPTION_LIMIT . '}/us', $text, $matches);

        return $matches[0] ?? '';
    }
}
