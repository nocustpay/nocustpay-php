<?php

declare(strict_types=1);

namespace NoCustPay\Tests;

use InvalidArgumentException;
use NoCustPay\Currency;
use PHPUnit\Framework\TestCase;

final class CurrencyTest extends TestCase
{
    public function test_it_knows_the_31_supported_currencies(): void
    {
        self::assertCount(31, Currency::SUPPORTED);
        self::assertTrue(Currency::isSupported('usd'));
        self::assertFalse(Currency::isSupported('XYZ'));
    }

    public function test_zero_decimal_currencies(): void
    {
        self::assertSame(0, Currency::precision('JPY'));
        self::assertSame(0, Currency::precision('KRW'));
        self::assertSame(0, Currency::precision('VND'));
        self::assertSame(2, Currency::precision('BDT'));
    }

    public function test_precision_is_case_insensitive(): void
    {
        self::assertSame(0, Currency::precision('jpy'));
    }

    public function test_precision_rejects_unsupported_currency(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Currency::precision('XYZ');
    }
}
