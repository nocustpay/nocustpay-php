<?php

declare(strict_types=1);

namespace NoCustPay\Tests\Service;

use NoCustPay\Client;
use NoCustPay\Tests\FakeTransport;
use PHPUnit\Framework\TestCase;

final class WebhookSecretServiceTest extends TestCase
{
    public function test_retrieve_maps_the_secret_and_events(): void
    {
        $transport = FakeTransport::respondingWithData(['secret' => 'whsec_1', 'events' => ['payment.paid', 'payment.expired']]);

        $secret = (new Client('key', Client::DEFAULT_BASE_URL, $transport))->webhookSecret->retrieve();

        self::assertSame('GET', $transport->lastRequest()->method());
        self::assertSame('https://api.nocustpay.com/v1/webhooks', $transport->lastRequest()->url());
        self::assertSame('whsec_1', $secret->secret());
        self::assertSame(['payment.paid', 'payment.expired'], $secret->events());
    }

    public function test_rotate_returns_the_new_secret(): void
    {
        $transport = FakeTransport::respondingWithData(['secret' => 'whsec_2']);

        $secret = (new Client('key', Client::DEFAULT_BASE_URL, $transport))->webhookSecret->rotate();

        self::assertSame('POST', $transport->lastRequest()->method());
        self::assertSame('https://api.nocustpay.com/v1/webhooks/secret', $transport->lastRequest()->url());
        self::assertNull($transport->lastRequest()->body());
        self::assertSame('whsec_2', $secret);
    }
}
