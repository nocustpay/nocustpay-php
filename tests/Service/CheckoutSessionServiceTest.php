<?php

declare(strict_types=1);

namespace NoCustPay\Tests\Service;

use NoCustPay\Client;
use NoCustPay\Data\CreateCheckoutSessionData;
use NoCustPay\PaymentStatus;
use NoCustPay\Tests\FakeTransport;
use PHPUnit\Framework\TestCase;

final class CheckoutSessionServiceTest extends TestCase
{
    public function test_create_posts_the_session_and_maps_the_response(): void
    {
        $transport = FakeTransport::respondingWithData($this->session('pending'), 201);

        $session = Client::make('key')->withTransport($transport)->checkoutSessions->create(
            CreateCheckoutSessionData::make('Ada Lovelace', 'ada@example.com', '24.27', 'usd')
                ->withExternalId('order-1042')
                ->withSuccessUrl('https://shop.example.com/thanks?order={CHECKOUT_SESSION_ID}')
        );

        $request = $transport->lastRequest();
        self::assertSame('POST', $request->method());
        self::assertSame('https://api.nocustpay.com/v1/checkout/sessions', $request->url());
        self::assertSame('application/json', $request->headers()['Content-Type']);
        self::assertSame([
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'amount' => '24.27',
            'currency' => 'USD',
            'external_id' => 'order-1042',
            'success_url' => 'https://shop.example.com/thanks?order={CHECKOUT_SESSION_ID}',
        ], $transport->lastJson());
        self::assertSame('01a14dd3-759d-71a1-8c94-2d494f8685ac', $session->id());
        self::assertSame('checkout.session', $session->object());
        self::assertSame('https://pay.nocustpay.com/checkout/tok', $session->url());
        self::assertTrue($session->isPending());
        self::assertSame('24.27', $session->amount());
        self::assertSame('USD', $session->currency());
        self::assertSame('Ada Lovelace', $session->customerName());
        self::assertSame('ada@example.com', $session->customerEmail());
        self::assertSame('order-1042', $session->externalId());
        self::assertSame('Pro plan', $session->description());
        self::assertSame(['cart_id' => '7781'], $session->metadata());
        self::assertSame('https://shop.example.com/thanks', $session->successUrl());
        self::assertNull($session->cancelUrl());
        self::assertSame('2026-10-04T11:00:00+00:00', $session->expiresAt());
        self::assertSame('2026-10-04T10:00:00+00:00', $session->createdAt());
    }

    public function test_retrieve_gets_the_session(): void
    {
        $transport = FakeTransport::respondingWithData($this->session('paid'));

        $session = Client::make('key')->withTransport($transport)->checkoutSessions->retrieve('sess_1');

        self::assertSame('GET', $transport->lastRequest()->method());
        self::assertSame('https://api.nocustpay.com/v1/checkout/sessions/sess_1', $transport->lastRequest()->url());
        self::assertNull($transport->lastRequest()->body());
        self::assertTrue($session->isPaid());
    }

    public function test_expire_posts_without_a_body(): void
    {
        $transport = FakeTransport::respondingWithData($this->session('cancelled'));

        $session = Client::make('key')->withTransport($transport)->checkoutSessions->expire('sess_1');

        self::assertSame('POST', $transport->lastRequest()->method());
        self::assertSame('https://api.nocustpay.com/v1/checkout/sessions/sess_1/expire', $transport->lastRequest()->url());
        self::assertNull($transport->lastRequest()->body());
        self::assertTrue($session->isCancelled());
    }

    /**
     * @dataProvider statuses
     */
    public function test_status_checks_match_only_their_own_status(string $status, string $check): void
    {
        $session = Client::make('key')->withTransport(FakeTransport::respondingWithData($this->session($status)))
            ->checkoutSessions->retrieve('sess_1');

        $checks = [
            'isPending' => $session->isPending(),
            'isPartiallyPaid' => $session->isPartiallyPaid(),
            'isPaid' => $session->isPaid(),
            'isUnderpaid' => $session->isUnderpaid(),
            'isOverpaid' => $session->isOverpaid(),
            'isExpired' => $session->isExpired(),
            'isCancelled' => $session->isCancelled(),
        ];
        foreach ($checks as $name => $result) {
            self::assertSame($name === $check, $result, $name);
        }
    }

    /**
     * @return list<array{0: string, 1: string}>
     */
    public function statuses(): array
    {
        return [
            [PaymentStatus::PENDING, 'isPending'],
            [PaymentStatus::PARTIALLY_PAID, 'isPartiallyPaid'],
            [PaymentStatus::PAID, 'isPaid'],
            [PaymentStatus::UNDERPAID, 'isUnderpaid'],
            [PaymentStatus::OVERPAID, 'isOverpaid'],
            [PaymentStatus::EXPIRED, 'isExpired'],
            [PaymentStatus::CANCELLED, 'isCancelled'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function session(string $status): array
    {
        return [
            'id' => '01a14dd3-759d-71a1-8c94-2d494f8685ac',
            'object' => 'checkout.session',
            'url' => 'https://pay.nocustpay.com/checkout/tok',
            'status' => $status,
            'amount' => '24.27',
            'currency' => 'USD',
            'customer_name' => 'Ada Lovelace',
            'customer_email' => 'ada@example.com',
            'external_id' => 'order-1042',
            'description' => 'Pro plan',
            'metadata' => ['cart_id' => '7781'],
            'success_url' => 'https://shop.example.com/thanks',
            'cancel_url' => null,
            'expires_at' => '2026-10-04T11:00:00+00:00',
            'created_at' => '2026-10-04T10:00:00+00:00',
        ];
    }
}
