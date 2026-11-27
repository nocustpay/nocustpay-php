<?php

declare(strict_types=1);

namespace NoCustPay\Tests;

use InvalidArgumentException;
use NoCustPay\Amount;
use PHPUnit\Framework\TestCase;

final class AmountTest extends TestCase
{
    /**
     * @dataProvider formats
     *
     * @param string|int|float $value
     */
    public function test_format_rounds_half_up_to_currency_precision($value, string $currency, string $expected): void
    {
        self::assertSame($expected, Amount::format($value, $currency));
    }

    /**
     * @return list<array{0: string|int|float, 1: string, 2: string}>
     */
    public function formats(): array
    {
        return [
            ['19.999', 'USD', '20.00'],
            ['19.994', 'USD', '19.99'],
            ['19.995', 'USD', '20.00'],
            ['1000.00', 'JPY', '1000'],
            ['999.5', 'JPY', '1000'],
            [25, 'EUR', '25.00'],
            [10.1, 'USD', '10.10'],
            ['0.10', 'USD', '0.10'],
            ['1234567.891', 'BDT', '1234567.89'],
            ['0.005', 'USD', '0.01'],
            ['99.999', 'USD', '100.00'],
            ['7', 'USD', '7.00'],
            ['.5', 'USD', '0.50'],
            [19.995, 'USD', '20.00'],
            [1500, 'JPY', '1500'],
        ];
    }

    /**
     * @dataProvider malformedValues
     */
    public function test_format_rejects_malformed_values(string $value): void
    {
        $this->expectException(InvalidArgumentException::class);

        Amount::format($value, 'USD');
    }

    /**
     * @return list<array{0: string}>
     */
    public function malformedValues(): array
    {
        return [[''], ['abc'], ['1,5'], ['-5'], ['1e3']];
    }

    public function test_format_rejects_unsupported_currency(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Amount::format('1.00', 'XYZ');
    }

    public function test_equals_compares_at_currency_precision(): void
    {
        self::assertTrue(Amount::equals('25.00', '25', 'USD'));
        self::assertTrue(Amount::equals('25.001', '25.00', 'USD'));
        self::assertFalse(Amount::equals('25.01', '25.00', 'USD'));
        self::assertTrue(Amount::equals('1000', '1000.00', 'JPY'));
        self::assertFalse(Amount::equals('24.99', '25.00', 'USD'));
    }
}
