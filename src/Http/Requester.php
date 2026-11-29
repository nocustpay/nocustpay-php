<?php

declare(strict_types=1);

namespace NoCustPay\Http;

use InvalidArgumentException;
use NoCustPay\Client;
use NoCustPay\Exception\ApiError;
use NoCustPay\Exception\AuthenticationError;
use NoCustPay\Exception\InsufficientBalance;
use NoCustPay\Exception\NoCustPayException;
use NoCustPay\Exception\RateLimited;
use NoCustPay\Exception\ValidationError;
use NoCustPay\Page;

/**
 * @internal
 */
final class Requester
{
    private string $apiKey;

    private string $baseUrl;

    private Transport $transport;

    public function __construct(string $apiKey, string $baseUrl, Transport $transport)
    {
        $this->apiKey = $apiKey;
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->transport = $transport;
    }

    /**
     * @param array<string, mixed> $query
     * @return array<mixed>
     */
    public function get(string $path, array $query = []): array
    {
        return $this->dataIn($this->send('GET', $path . $this->queryStringOf($query)));
    }

    /**
     * @param array<string, mixed> $body
     * @return array<mixed>
     */
    public function post(string $path, array $body = []): array
    {
        return $this->dataIn($this->send('POST', $path, $body === [] ? null : $this->jsonOf($body)));
    }

    /**
     * @param array<string, mixed> $body
     * @return array<mixed>
     */
    public function patch(string $path, array $body): array
    {
        return $this->dataIn($this->send('PATCH', $path, $this->jsonOf($body)));
    }

    public function delete(string $path): void
    {
        $this->send('DELETE', $path);
    }

    /**
     * @param array<string, string> $files
     * @return array<mixed>
     */
    public function upload(string $path, array $files): array
    {
        if ($files === []) {
            throw new InvalidArgumentException('Pass at least one file to upload.');
        }

        $parts = [];
        foreach ($files as $name => $file) {
            if (!is_file($file) || !is_readable($file)) {
                throw new InvalidArgumentException(sprintf('The file "%s" cannot be read.', $file));
            }

            $parts[] = new FilePart($name, $file);
        }

        return $this->dataIn($this->send('POST', $path, null, $parts));
    }

    /**
     * @template T
     * @param array<string, mixed> $query
     * @param callable(array<mixed>): T $map
     * @return Page<T>
     */
    public function page(string $path, array $query, callable $map): Page
    {
        $body = $this->send('GET', $path . $this->queryStringOf($query));
        $cursor = $body['next_cursor'] ?? null;

        return new Page(
            array_map($map, Attributes::arraysIn($body['data'] ?? null)),
            is_string($cursor) && $cursor !== '' ? $cursor : null,
            function (string $next) use ($path, $query, $map): Page {
                return $this->page($path, ['cursor' => $next] + $query, $map);
            }
        );
    }

    /**
     * @param list<FilePart> $files
     * @return array<mixed>
     */
    private function send(string $method, string $path, ?string $json = null, array $files = []): array
    {
        $headers = [
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Accept' => 'application/json',
            'User-Agent' => 'nocustpay-php/' . Client::VERSION,
        ];
        if ($json !== null) {
            $headers['Content-Type'] = 'application/json';
        }

        $response = $this->transport->send(new Request($method, $this->baseUrl . $path, $headers, $json, $files));

        return $this->decoded($response);
    }

    /**
     * @param array<string, mixed> $query
     */
    private function queryStringOf(array $query): string
    {
        $pairs = [];
        foreach ($query as $name => $value) {
            $key = is_array($value) ? $name . '[]' : $name;
            foreach (is_array($value) ? $value : [$value] as $item) {
                if (is_bool($item)) {
                    $pairs[] = rawurlencode($key) . '=' . ($item ? 'true' : 'false');
                } elseif (is_scalar($item)) {
                    $pairs[] = rawurlencode($key) . '=' . rawurlencode((string) $item);
                }
            }
        }

        return $pairs === [] ? '' : '?' . implode('&', $pairs);
    }

    /**
     * @param array<string, mixed> $body
     */
    private function jsonOf(array $body): string
    {
        $json = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            throw new ApiError('The request could not be encoded as JSON.', 0);
        }

        return $json;
    }

    /**
     * @param array<mixed> $body
     * @return array<mixed>
     */
    private function dataIn(array $body): array
    {
        $data = $body['data'] ?? null;

        return is_array($data) ? $data : [];
    }

    /**
     * @return array<mixed>
     */
    private function decoded(Response $response): array
    {
        $status = $response->status();
        $data = json_decode($response->body(), true);
        $data = is_array($data) ? $data : null;

        if ($status >= 200 && $status < 300) {
            if ($status === 204) {
                return [];
            }
            if ($data === null) {
                throw new ApiError('The NoCustPay API returned an unreadable response.', $status);
            }

            return $data;
        }

        throw $this->failureFor($response, $data ?? []);
    }

    /**
     * @param array<mixed> $data
     */
    private function failureFor(Response $response, array $data): NoCustPayException
    {
        $status = $response->status();
        $message = is_string($data['message'] ?? null) ? $data['message'] : 'The NoCustPay API request failed.';

        if ($status === 422) {
            return new ValidationError($message, $this->fieldErrorsIn($data));
        }
        if ($status === 402) {
            return new InsufficientBalance($message, 402);
        }
        if ($status === 401 || $status === 403) {
            return new AuthenticationError($message, $status);
        }
        if ($status === 429) {
            return new RateLimited($message, $this->secondsIn($response->header('Retry-After')));
        }

        return new ApiError($message, $status);
    }

    /**
     * @param array<mixed> $data
     * @return array<string, list<string>>
     */
    private function fieldErrorsIn(array $data): array
    {
        $errors = [];
        $raw = is_array($data['errors'] ?? null) ? $data['errors'] : [];
        foreach ($raw as $field => $messages) {
            $errors[(string) $field] = array_values(array_filter((array) $messages, 'is_string'));
        }

        return $errors;
    }

    private function secondsIn(?string $retryAfter): ?int
    {
        if ($retryAfter === null) {
            return null;
        }
        if (ctype_digit($retryAfter)) {
            return (int) $retryAfter;
        }

        $retryAt = strtotime($retryAfter);

        return $retryAt === false ? null : max(0, $retryAt - time());
    }
}
