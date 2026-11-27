<?php

declare(strict_types=1);

namespace NoCustPay;

final class WebhookEvent
{
    /** @var string */
    private $id;

    /** @var string */
    private $event;

    /** @var string */
    private $createdAt;

    /** @var Payment */
    private $payment;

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
