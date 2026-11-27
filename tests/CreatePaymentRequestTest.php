<?php

declare(strict_types=1);

namespace NoCustPay\Tests;

use NoCustPay\CreatePaymentRequest;
use PHPUnit\Framework\TestCase;

final class CreatePaymentRequestTest extends TestCase
{
    public function test_to_array_formats_amount_and_upper_cases_currency(): void
    {
        $data = (new CreatePaymentRequest('A', 'a@x.io', '1000.00', 'jpy'))->toArray();

        self::assertSame('1000', $data['amount']);
        self::assertSame('JPY', $data['currency']);
    }

    public function test_optional_fields_are_omitted_until_set(): void
    {
        $request = new CreatePaymentRequest('A', 'a@x.io', '1', 'USD');

        self::assertSame(['name', 'email', 'amount', 'currency'], array_keys($request->toArray()));
    }

    public function test_withers_are_immutable_and_set_their_fields(): void
    {
        $base = new CreatePaymentRequest('A', 'a@x.io', '1', 'USD');
        $full = $base->withDescription('Order #1')
            ->withSuccessUrl('https://s.test/ok')
            ->withCancelUrl('https://s.test/no')
            ->withWebhookUrl('https://s.test/hook')
            ->withMetadata(['platform' => 'whmcs', 'invoice_id' => 7]);

        self::assertCount(4, $base->toArray());
        self::assertSame('Order #1', $full->toArray()['description']);
        self::assertSame('https://s.test/ok', $full->toArray()['success_url']);
        self::assertSame('https://s.test/no', $full->toArray()['cancel_url']);
        self::assertSame('https://s.test/hook', $full->toArray()['webhook_url']);
        self::assertSame(['platform' => 'whmcs', 'invoice_id' => 7], $full->toArray()['metadata']);
    }

    public function test_description_is_cut_to_255_characters_without_splitting_multibyte(): void
    {
        $request = (new CreatePaymentRequest('A', 'a@x.io', '1', 'USD'))->withDescription(str_repeat('ক', 300));
        $description = $request->toArray()['description'];

        self::assertSame(255, mb_strlen($description, 'UTF-8'));
        self::assertTrue(mb_check_encoding($description, 'UTF-8'));
    }

    public function test_it_never_sends_external_id(): void
    {
        $request = new CreatePaymentRequest('A', 'a@x.io', '1', 'USD');
        $withers = [
            $request,
            $request->withDescription('d'),
            $request->withSuccessUrl('u'),
            $request->withCancelUrl('u'),
            $request->withWebhookUrl('u'),
            $request->withMetadata(['platform' => 'edd']),
        ];

        foreach ($withers as $variant) {
            self::assertArrayNotHasKey('external_id', $variant->toArray());
        }
    }
}
