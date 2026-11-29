<?php

declare(strict_types=1);

namespace NoCustPay\Service;

use NoCustPay\Http\Attributes;
use NoCustPay\Http\Requester;
use NoCustPay\WebhookSecret;

final class WebhookSecretService
{
    private Requester $requester;

    public function __construct(Requester $requester)
    {
        $this->requester = $requester;
    }

    public function retrieve(): WebhookSecret
    {
        return WebhookSecret::fromArray($this->requester->get('/webhooks'));
    }

    public function rotate(): string
    {
        return Attributes::of($this->requester->post('/webhooks/secret'))->string('secret');
    }
}
