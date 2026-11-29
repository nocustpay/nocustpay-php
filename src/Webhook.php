<?php

declare(strict_types=1);

namespace NoCustPay;

use NoCustPay\Exception\InvalidSignature;

final class Webhook
{
    public static function receive(string $secret): WebhookEvent
    {
        $signature = $_SERVER['HTTP_X_WEBHOOK_SIGNATURE'] ?? null;

        return self::verify((string) file_get_contents('php://input'), is_string($signature) ? $signature : null, $secret);
    }

    public static function verify(string $rawBody, ?string $signature, string $secret): WebhookEvent
    {
        $provided = strtolower(trim((string) $signature));
        if (trim($secret) === '' || $provided === '' || ! hash_equals(hash_hmac('sha256', $rawBody, $secret), $provided)) {
            throw new InvalidSignature('Invalid webhook signature');
        }

        $body = json_decode($rawBody, true);
        $data = is_array($body) ? ($body['data'] ?? null) : null;
        if (! is_array($data)) {
            throw new InvalidSignature('Malformed webhook');
        }

        return new WebhookEvent(
            self::text($body, 'id'),
            self::text($body, 'event'),
            self::text($body, 'created_at'),
            Payment::fromArray($data)
        );
    }

    /**
     * @param array<mixed> $body
     */
    private static function text(array $body, string $key): string
    {
        $value = $body[$key] ?? null;

        return is_scalar($value) ? (string) $value : '';
    }
}
