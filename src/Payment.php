<?php

declare(strict_types=1);

namespace NoCustPay;

final class Payment
{
    /** @var array<mixed> */
    private $data;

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

    public function id(): string
    {
        return $this->text('id') ?? '';
    }

    public function status(): string
    {
        return $this->text('status') ?? '';
    }

    public function isPending(): bool
    {
        return $this->status() === PaymentStatus::PENDING;
    }

    public function isPaid(): bool
    {
        return $this->status() === PaymentStatus::PAID;
    }

    public function isOverpaid(): bool
    {
        return $this->status() === PaymentStatus::OVERPAID;
    }

    public function isUnderpaid(): bool
    {
        return $this->status() === PaymentStatus::UNDERPAID;
    }

    public function isExpired(): bool
    {
        return $this->status() === PaymentStatus::EXPIRED;
    }

    public function isCancelled(): bool
    {
        return $this->status() === PaymentStatus::CANCELLED;
    }

    public function amount(): string
    {
        return $this->text('amount') ?? '';
    }

    public function currency(): string
    {
        return $this->text('currency') ?? '';
    }

    public function checkoutUrl(): ?string
    {
        return $this->text('checkout_url');
    }

    public function coin(): ?string
    {
        return $this->text('coin');
    }

    public function network(): ?string
    {
        return $this->text('network');
    }

    public function txHash(): ?string
    {
        return $this->text('tx_hash');
    }

    public function receivedAmount(): ?string
    {
        return $this->text('received_amount');
    }

    public function explorerUrl(): ?string
    {
        return $this->text('explorer_url');
    }

    /**
     * @return array<string, mixed>
     */
    public function metadata(): array
    {
        $raw = $this->data['metadata'] ?? null;
        $metadata = [];
        foreach (is_array($raw) ? $raw : [] as $key => $value) {
            $metadata[(string) $key] = $value;
        }

        return $metadata;
    }

    public function expiresAt(): ?string
    {
        return $this->text('expires_at');
    }

    public function paidAt(): ?string
    {
        return $this->text('paid_at');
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

    private function text(string $key): ?string
    {
        $value = $this->data[$key] ?? null;

        return is_scalar($value) ? (string) $value : null;
    }
}
