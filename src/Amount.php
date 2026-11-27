<?php

declare(strict_types=1);

namespace NoCustPay;

use InvalidArgumentException;

final class Amount
{
    /**
     * @param string|int|float $value
     */
    public static function format($value, string $currency): string
    {
        $precision = Currency::precision($currency);
        [$whole, $fraction] = self::partsOf(self::decimalStringOf($value));

        $digits = $whole . str_pad(substr($fraction, 0, $precision), $precision, '0');
        if (self::roundsUp($fraction, $precision)) {
            $digits = self::increment($digits);
        }

        if ($precision === 0) {
            return $digits;
        }

        return substr($digits, 0, -$precision) . '.' . substr($digits, -$precision);
    }

    public static function equals(string $a, string $b, string $currency): bool
    {
        return self::format($a, $currency) === self::format($b, $currency);
    }

    /**
     * @param string|int|float $value
     */
    private static function decimalStringOf($value): string
    {
        $text = is_float($value) ? sprintf('%.10F', $value) : (string) $value;

        if (preg_match('/^(?:\d+(?:\.\d*)?|\.\d+)$/', $text) !== 1) {
            throw new InvalidArgumentException(sprintf('Invalid amount "%s".', $text));
        }

        return $text;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private static function partsOf(string $decimal): array
    {
        $parts = explode('.', $decimal) + [1 => ''];

        return [$parts[0] === '' ? '0' : $parts[0], $parts[1]];
    }

    private static function roundsUp(string $fraction, int $precision): bool
    {
        return isset($fraction[$precision]) && $fraction[$precision] >= '5';
    }

    private static function increment(string $digits): string
    {
        for ($position = strlen($digits) - 1; $position >= 0; $position--) {
            if ($digits[$position] !== '9') {
                $digits[$position] = (string) ((int) $digits[$position] + 1);

                return $digits;
            }

            $digits[$position] = '0';
        }

        return '1' . $digits;
    }
}
