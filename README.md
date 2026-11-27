# nocustpay-php

PHP SDK for the NoCustPay crypto payment API. Requires PHP 7.4 or newer and `ext-json`; `ext-curl` is needed for the default `CurlTransport`.

## Install

```bash
composer require nocustpay/nocustpay-php
```

## Create a payment

```php
use NoCustPay\Client;
use NoCustPay\CreatePaymentRequest;

$client = new Client('your-api-key');

$payment = $client->createPayment(
    (new CreatePaymentRequest('Jane Doe', 'jane@example.com', '25.00', 'USD'))
        ->withDescription('Order #42')
        ->withSuccessUrl('https://shop.example/thank-you')
        ->withCancelUrl('https://shop.example/checkout')
        ->withWebhookUrl('https://shop.example/nocustpay/webhook')
        ->withMetadata(['order_id' => '42'])
);

header('Location: ' . $payment->checkoutUrl());
```

The API key needs the `payments:write` and `payments:read` permissions. `metadata` comes back unchanged on the payment, so use it to find your own order later.

## Handle the webhook

```php
use NoCustPay\Exception\InvalidSignature;
use NoCustPay\Webhook;

try {
    $event = Webhook::verify(
        file_get_contents('php://input'),
        $_SERVER['HTTP_X_WEBHOOK_SIGNATURE'] ?? null,
        'your-webhook-secret'
    );
} catch (InvalidSignature $e) {
    http_response_code(401);
    exit;
}

$payment = $event->payment();
$orderId = $payment->metadata()['order_id'] ?? null;

if ($payment->isPaid()) {
    // the full amount arrived
} elseif ($payment->isOverpaid()) {
    // more than the amount arrived
} elseif ($payment->isUnderpaid()) {
    // less than the amount arrived
} elseif ($payment->isExpired() || $payment->isCancelled()) {
    // nothing arrived in time
}

http_response_code(200);
```

Always pass the raw request body to `Webhook::verify()`. NoCustPay may send the same event more than once, so make your handling safe to repeat (for example, store `$payment->id()` and skip ids you have already handled).

## Check a payment

When the customer comes back to `success_url`, NoCustPay adds `?payment_id=…`. Fetch the payment instead of trusting the URL:

```php
$payment = $client->getPayment($_GET['payment_id']);

if ($payment->isPaid()) {
    // show the paid page
}
```

## Payment

| Method | Returns |
| --- | --- |
| `id()`, `status()`, `amount()`, `currency()` | the payment's id, status and requested amount |
| `isPending()`, `isPaid()`, `isOverpaid()`, `isUnderpaid()`, `isExpired()`, `isCancelled()` | one of these is true for each status |
| `receivedAmount()`, `coin()`, `network()`, `txHash()`, `explorerUrl()` | details of the transfer, once one arrived |
| `checkoutUrl()` | where to send the customer |
| `metadata()` | the metadata you sent |

## Exceptions

All extend `NoCustPay\Exception\NoCustPayException`.

| Exception | Raised when |
| --- | --- |
| `AuthenticationError` | The API key is missing, wrong or lacks a permission |
| `InsufficientBalance` | The NoCustPay balance is too low to accept the payment |
| `ValidationError` | The API rejected the request (`errors()` lists the fields) |
| `RateLimited` | Too many requests |
| `ApiError` | Any other API failure (`status()` is the HTTP code) |
| `NetworkError` | The API could not be reached |
| `InvalidSignature` | A webhook signature is missing or wrong, or the body is malformed |
