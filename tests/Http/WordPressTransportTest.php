<?php

declare(strict_types=1);

namespace NoCustPay\Tests\Http;

use NoCustPay\Http\FilePart;
use NoCustPay\Http\Request;
use NoCustPay\Http\WordPressTransport;
use NoCustPay\Tests\CreatesTemporaryFiles;
use PHPUnit\Framework\TestCase;
use WordPressFunctions;

final class WordPressTransportTest extends TestCase
{
    use CreatesTemporaryFiles;

    public static function setUpBeforeClass(): void
    {
        if (!function_exists('wp_remote_request')) {
            require __DIR__ . '/../Fixtures/wordpress-functions.php';
        }
    }

    protected function setUp(): void
    {
        WordPressFunctions::$response = [
            'response' => ['code' => 200],
            'body' => '{"data":{}}',
            'headers' => ['Retry-After' => '3', 'Set-Cookie' => ['a=1', 'b=2']],
        ];
    }

    public function test_it_sends_json_requests_and_reads_headers(): void
    {
        $response = (new WordPressTransport(9))->send(new Request('PATCH', 'https://api.test/v1/x', ['Accept' => 'application/json'], '{"a":1}'));

        $sent = WordPressFunctions::$lastRequest;
        self::assertNotNull($sent);
        self::assertSame('https://api.test/v1/x', $sent['url']);
        self::assertSame(['method' => 'PATCH', 'headers' => ['Accept' => 'application/json'], 'timeout' => 9, 'body' => '{"a":1}'], $sent['arguments']);
        self::assertSame(200, $response->status());
        self::assertSame('3', $response->header('retry-after'));
        self::assertSame('a=1, b=2', $response->header('Set-Cookie'));
    }

    public function test_it_builds_a_multipart_body_for_files(): void
    {
        $path = $this->temporaryFile('icon.png', 'icon-bytes');

        (new WordPressTransport())->send(new Request('POST', 'https://api.test/v1/branding/images', ['Accept' => 'application/json'], null, [
            new FilePart('icon', $path),
        ]));

        $sent = WordPressFunctions::$lastRequest;
        self::assertNotNull($sent);
        $headers = $sent['arguments']['headers'];
        self::assertIsArray($headers);
        self::assertSame(1, preg_match('/^multipart\/form-data; boundary=(.+)$/', (string) $headers['Content-Type'], $match));
        $boundary = $match[1];
        self::assertSame(
            '--' . $boundary . "\r\n"
            . 'Content-Disposition: form-data; name="icon"; filename="' . basename($path) . "\"\r\n"
            . "Content-Type: image/png\r\n\r\n"
            . "icon-bytes\r\n"
            . '--' . $boundary . "--\r\n",
            $sent['arguments']['body']
        );
    }
}
