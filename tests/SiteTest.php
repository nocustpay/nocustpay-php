<?php

declare(strict_types=1);

namespace NoCustPay\Tests;

use NoCustPay\Site;
use PHPUnit\Framework\TestCase;

final class SiteTest extends TestCase
{
    public function test_fingerprint_is_the_first_sixteen_hex_chars_of_the_normalised_url_hash(): void
    {
        self::assertSame(
            substr(hash('sha256', 'https://shop.example/store'), 0, 16),
            Site::fingerprint('https://shop.example/store')
        );
    }

    public function test_fingerprint_ignores_scheme_and_host_case_and_trailing_slash(): void
    {
        self::assertSame(
            Site::fingerprint('https://shop.example/store'),
            Site::fingerprint('HTTPS://Shop.Example/store/')
        );
    }

    public function test_fingerprint_keeps_the_path(): void
    {
        self::assertNotSame(
            Site::fingerprint('https://shop.example/store'),
            Site::fingerprint('https://shop.example/other')
        );
        self::assertNotSame(
            Site::fingerprint('https://shop.example/Store'),
            Site::fingerprint('https://shop.example/store')
        );
    }

    public function test_fingerprint_keeps_the_port(): void
    {
        self::assertNotSame(
            Site::fingerprint('http://localhost:8080/'),
            Site::fingerprint('http://localhost:8081/')
        );
    }
}
