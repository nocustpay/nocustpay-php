<?php

declare(strict_types=1);

namespace NoCustPay\Data;

use NoCustPay\Amount;

final class CreateCheckoutSessionData
{
    use HoldsFields;

    private const DESCRIPTION_LIMIT = 255;

    /**
     * @param string|int|float $amount
     */
    public static function make(string $name, string $email, $amount, string $currency): self
    {
        return new self([
            'name' => $name,
            'email' => $email,
            'amount' => Amount::format($amount, $currency),
            'currency' => strtoupper($currency),
        ]);
    }

    public function withDescription(string $description): self
    {
        return $this->with('description', $this->cut($description));
    }

    public function withExternalId(string $externalId): self
    {
        return $this->with('external_id', $externalId);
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
     * @param array<string, mixed> $metadata
     */
    public function withMetadata(array $metadata): self
    {
        return $this->with('metadata', $metadata);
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
