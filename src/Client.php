<?php

declare(strict_types=1);

namespace NoCustPay;

use NoCustPay\Exception\ApiError;
use NoCustPay\Exception\AuthenticationError;
use NoCustPay\Exception\InsufficientBalance;
use NoCustPay\Exception\RateLimited;
use NoCustPay\Exception\ValidationError;
use NoCustPay\Http\CurlTransport;
use NoCustPay\Http\Request;
use NoCustPay\Http\Response;
use NoCustPay\Http\Transport;

final class Client
{
    public const VERSION = '1.0.0';
    public const DEFAULT_BASE_URL = 'https://api.nocustpay.com/v1';

    /** @var string */
    private $apiKey;

    /** @var string */
    private $baseUrl;

    /** @var Transport */
    private $transport;

    public function __construct(string $apiKey, string $baseUrl = self::DEFAULT_BASE_URL, ?Transport $transport = null)
    {
        $this->apiKey = $apiKey;
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->transport = $transport ?? new CurlTransport();
    }

    public function createPayment(CreatePaymentRequest $request): Payment
    {
        $body = json_encode($request->toArray());
        if ($body === false) {
            throw new ApiError('The payment request could not be encoded as JSON.', 0);
        }

        return $this->paymentFrom('POST', '/payments', $body);
    }

    public function getPayment(string $paymentId): Payment
    {
        return $this->paymentFrom('GET', '/payments/' . rawurlencode($paymentId) . '/verify', null);
    }

    private function paymentFrom(string $method, string $path, ?string $body): Payment
    {
        $response = $this->transport->send(new Request($method, $this->baseUrl . $path, $this->headers(), $body));
        $data = $this->decoded($response);

        $payload = $data['data'] ?? $data;

        return Payment::fromArray(is_array($payload) ? $payload : []);
    }

    /**
     * @return array<string, string>
     */
    private function headers(): array
    {
        return [
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'User-Agent' => 'nocustpay-php/' . self::VERSION,
        ];
    }

    /**
     * @return array<mixed>
     */
    private function decoded(Response $response): array
    {
        $data = json_decode($response->body(), true);
        $data = is_array($data) ? $data : null;

        if ($response->status() >= 200 && $response->status() < 300) {
            if ($data === null) {
                throw new ApiError('The NoCustPay API returned an unreadable response.', $response->status());
            }

            return $data;
        }

        throw $this->failureFor($response->status(), $data ?? []);
    }

    /**
     * @param array<mixed> $data
     */
    private function failureFor(int $status, array $data): \Exception
    {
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
            return new RateLimited($message, 429);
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
}
