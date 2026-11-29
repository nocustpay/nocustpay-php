<?php

declare(strict_types=1);

namespace NoCustPay;

final class WebhookEvent
{
    private string $id;

    private string $event;

    private string $createdAt;

    private Payment $payment;

    public function __construct(string $id, string $event, string $createdAt, Payment $payment)
    {
        $this->id = $id;
        $this->event = $event;
        $this->createdAt = $createdAt;
        $this->payment = $payment;
    }

    public function id(): string
    {
        return $this->id;
    }

    public function event(): string
    {
        return $this->event;
    }

    public function createdAt(): string
    {
        return $this->createdAt;
    }

    public function payment(): Payment
    {
        return $this->payment;
    }
}
