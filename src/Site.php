<?php

declare(strict_types=1);

namespace NoCustPay;

final class Site
{
    public static function fingerprint(string $baseUrl): string
    {
        return substr(hash('sha256', self::normalised($baseUrl)), 0, 16);
    }

    private static function normalised(string $baseUrl): string
    {
        $parts = parse_url(trim($baseUrl));
        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host'])) {
            return rtrim(trim($baseUrl), '/');
        }

        $port = isset($parts['port']) ? ':' . $parts['port'] : '';

        return strtolower($parts['scheme'] . '://' . $parts['host']) . $port . rtrim($parts['path'] ?? '', '/');
    }
}
