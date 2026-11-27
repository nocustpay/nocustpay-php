<?php

declare(strict_types=1);

namespace NoCustPay;

use InvalidArgumentException;

final class Currency
{
    public const SUPPORTED = [
        'USD', 'EUR', 'GBP', 'CAD', 'AUD', 'JPY', 'CNY', 'KRW', 'INR', 'BDT',
        'PKR', 'LKR', 'NPR', 'IDR', 'MYR', 'SGD', 'THB', 'PHP', 'VND', 'AED',
        'SAR', 'TRY', 'EGP', 'NGN', 'KES', 'GHS', 'ZAR', 'BRL', 'MXN', 'ARS',
        'COP',
    ];

    private const ZERO_DECIMAL = ['JPY', 'KRW', 'VND'];

    public static function isSupported(string $code): bool
    {
        return in_array(strtoupper($code), self::SUPPORTED, true);
    }

    public static function precision(string $code): int
    {
        if (!self::isSupported($code)) {
            throw new InvalidArgumentException(sprintf('Unsupported currency "%s".', $code));
        }

        return in_array(strtoupper($code), self::ZERO_DECIMAL, true) ? 0 : 2;
    }
}
