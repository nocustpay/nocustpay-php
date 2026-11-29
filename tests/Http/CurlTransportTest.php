<?php

declare(strict_types=1);

namespace NoCustPay\Tests\Http;

use NoCustPay\Exception\NetworkError;
use NoCustPay\Http\CurlTransport;
use NoCustPay\Http\FilePart;
use NoCustPay\Http\Request;
use NoCustPay\Http\Response;
use NoCustPay\Tests\CreatesTemporaryFiles;
use PHPUnit\Framework\TestCase;

final class CurlTransportTest extends TestCase
{
    use CreatesTemporaryFiles;

    /** @var resource|null */
    private static $server;

    /** @var int */
    private static $port;

    public static function setUpBeforeClass(): void
    {
        self::$port = self::freePort();
        self::$server = proc_open(
            [PHP_BINARY, '-S', '127.0.0.1:' . self::$port, __DIR__ . '/../Fixtures/echo-router.php'],
            [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']],
            $pipes
        );

        for ($attempt = 0; $attempt < 50 && !self::accepting(self::$port); $attempt++) {
            usleep(100000);
        }
    }

    public static function tearDownAfterClass(): void
    {
        if (is_resource(self::$server)) {
            proc_terminate(self::$server);
            proc_close(self::$server);
        }
    }

    public function test_it_returns_status_and_body_of_a_successful_request(): void
    {
        $request = new Request('POST', $this->url('/201'), ['Authorization' => 'Bearer k'], '{"a":1}');

        $response = (new CurlTransport(5))->send($request);

        $echo = json_decode($response->body(), true);
        self::assertSame(201, $response->status());
        self::assertSame('POST', $echo['method']);
        self::assertSame('Bearer k', $echo['authorization']);
        self::assertSame('{"a":1}', $echo['body']);
    }

    public function test_it_returns_error_statuses_as_responses(): void
    {
        $response = (new CurlTransport(5))->send(new Request('GET', $this->url('/422'), [], null));

        self::assertSame(422, $response->status());
    }

    public function test_it_returns_response_headers_in_lower_case(): void
    {
        $response = (new CurlTransport(5))->send(new Request('GET', $this->url('/429'), [], null));

        self::assertSame('7', $response->header('Retry-After'));
        self::assertSame('7', $response->headers()['retry-after']);
        self::assertSame('application/json', $response->header('content-type'));
    }

    /**
     * @dataProvider methodsWithJson
     */
    public function test_it_sends_patch_and_delete(string $method, ?string $body): void
    {
        $echo = $this->echoOf((new CurlTransport(5))->send(new Request($method, $this->url('/200'), [], $body)));

        self::assertSame($method, $echo['method']);
        self::assertSame((string) $body, $echo['body']);
    }

    /**
     * @return list<array{0: string, 1: string|null}>
     */
    public function methodsWithJson(): array
    {
        return [['PATCH', '{"phone":null}'], ['DELETE', null]];
    }

    public function test_a_post_without_a_body_sends_a_zero_content_length(): void
    {
        $echo = $this->echoOf((new CurlTransport(5))->send(new Request('POST', $this->url('/200'), [], null)));

        self::assertSame('POST', $echo['method']);
        self::assertSame('0', $echo['content_length']);
    }

    public function test_it_uploads_files_as_multipart(): void
    {
        $request = new Request('POST', $this->url('/200'), ['Authorization' => 'Bearer k'], null, [
            new FilePart('icon', $this->temporaryFile('icon.png', 'icon-bytes')),
            new FilePart('logo', $this->temporaryFile('logo.jpg', 'logo-bytes')),
        ]);

        $echo = $this->echoOf((new CurlTransport(5))->send($request));

        self::assertSame('Bearer k', $echo['authorization']);
        self::assertStringStartsWith('multipart/form-data; boundary=', (string) $echo['content_type']);
        self::assertSame(['name' => 'icon.png', 'type' => 'image/png', 'contents' => 'icon-bytes'], $echo['files']['icon']);
        self::assertSame(['name' => 'logo.jpg', 'type' => 'image/jpeg', 'contents' => 'logo-bytes'], $echo['files']['logo']);
    }

    public function test_it_raises_network_error_when_nothing_is_listening(): void
    {
        $this->expectException(NetworkError::class);

        (new CurlTransport(2))->send(new Request('GET', 'http://127.0.0.1:' . self::freePort() . '/', [], null));
    }

    /**
     * @return array<string, mixed>
     */
    private function echoOf(Response $response): array
    {
        $echo = json_decode($response->body(), true);

        return is_array($echo) ? $echo : [];
    }

    private function url(string $path): string
    {
        return 'http://127.0.0.1:' . self::$port . $path;
    }

    private static function freePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $name = (string) stream_socket_get_name($socket, false);
        fclose($socket);

        return (int) substr($name, (int) strrpos($name, ':') + 1);
    }

    private static function accepting(int $port): bool
    {
        $connection = @fsockopen('127.0.0.1', $port, $code, $message, 0.2);
        if ($connection === false) {
            return false;
        }
        fclose($connection);

        return true;
    }
}
