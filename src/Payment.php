<?php

declare(strict_types=1);

namespace NoCustPay;

use NoCustPay\Http\Attributes;

final class Payment
{
    use ChecksPaymentStatus;

    private Attributes $attributes;

    private function __construct(Attributes $attributes)
    {
        $this->attributes = $attributes;
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(Attributes::of($data));
    }

    public function id(): string
    {
        return $this->attributes->string('id');
    }

    public function externalId(): ?string
    {
        return $this->attributes->nullableString('external_id');
    }

    public function status(): string
    {
        return $this->attributes->string('status');
    }

    public function amount(): string
    {
        return $this->attributes->string('amount');
    }

    public function currency(): string
    {
        return $this->attributes->string('currency');
    }

    public function usdAmount(): ?string
    {
        return $this->attributes->nullableString('usd_amount');
    }

    public function exchangeRate(): ?string
    {
        return $this->attributes->nullableString('exchange_rate');
    }

    public function fee(): ?string
    {
        return $this->attributes->nullableString('fee');
    }

    public function total(): ?string
    {
        return $this->attributes->nullableString('total');
    }

    public function coin(): ?string
    {
        return $this->attributes->nullableString('coin');
    }

    public function network(): ?string
    {
        return $this->attributes->nullableString('network');
    }

    public function cryptoAmount(): ?string
    {
        return $this->attributes->nullableString('crypto_amount');
    }

    public function receivedAmount(): ?string
    {
        return $this->attributes->nullableString('received_amount');
    }

    public function txHash(): ?string
    {
        return $this->attributes->nullableString('tx_hash');
    }

    public function explorerUrl(): ?string
    {
        return $this->attributes->nullableString('explorer_url');
    }

    public function description(): ?string
    {
        return $this->attributes->nullableString('description');
    }

    /**
     * @return array<string, mixed>
     */
    public function metadata(): array
    {
        return $this->attributes->map('metadata');
    }

    public function expiresAt(): ?string
    {
        return $this->attributes->nullableString('expires_at');
    }

    public function paidAt(): ?string
    {
        return $this->attributes->nullableString('paid_at');
    }

    public function createdAt(): ?string
    {
        return $this->attributes->nullableString('created_at');
    }

    public function orderReference(string $platform, string $key, ?string $site = null): ?string
    {
        $metadata = $this->metadata();
        if (($metadata['platform'] ?? null) !== $platform) {
            return null;
        }

        if ($site !== null && ($metadata['site'] ?? null) !== $site) {
            return null;
        }

        $value = $metadata[$key] ?? null;

        return is_scalar($value) ? (string) $value : null;
    }
}
