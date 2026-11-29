<?php

declare(strict_types=1);

final class WordPressFunctions
{
    /** @var array{url: string, arguments: array<string, mixed>}|null */
    public static ?array $lastRequest = null;

    /** @var array<string, mixed> */
    public static array $response = [];
}

/**
 * @param array<string, mixed> $arguments
 * @return array<string, mixed>
 */
function wp_remote_request(string $url, array $arguments = []): array
{
    WordPressFunctions::$lastRequest = ['url' => $url, 'arguments' => $arguments];

    return WordPressFunctions::$response;
}

/**
 * @param mixed $thing
 */
function is_wp_error($thing): bool
{
    return false;
}

/**
 * @param array<string, mixed> $response
 */
function wp_remote_retrieve_response_code(array $response): int
{
    return $response['response']['code'];
}

/**
 * @param array<string, mixed> $response
 */
function wp_remote_retrieve_body(array $response): string
{
    return $response['body'];
}

/**
 * @param array<string, mixed> $response
 * @return array<string, mixed>
 */
function wp_remote_retrieve_headers(array $response): array
{
    return $response['headers'];
}
