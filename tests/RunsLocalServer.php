<?php

declare(strict_types=1);

namespace NoCustPay\Tests;

trait RunsLocalServer
{
    /** @var resource|null */
    private static $server;

    /** @var int */
    private static $port;

    private static function startServer(string $router): void
    {
        self::$port = self::freePort();
        self::$server = proc_open(
            [PHP_BINARY, '-S', '127.0.0.1:' . self::$port, $router],
            [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']],
            $pipes
        );

        for ($attempt = 0; $attempt < 50 && !self::accepting(self::$port); $attempt++) {
            usleep(100000);
        }
    }

    private static function stopServer(): void
    {
        if (is_resource(self::$server)) {
            proc_terminate(self::$server);
            proc_close(self::$server);
        }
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
