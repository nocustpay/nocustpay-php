# nocustpay-php

PHP SDK for the NoCustPay crypto payment API. Requires PHP 7.4 or newer and `ext-json`; `ext-curl` is needed for the default `CurlTransport`.

## Install

```bash
composer require nocustpay/nocustpay-php
```

## Create a payment and redirect

```php
use NoCustPay\Client;
use NoCustPay\CreatePaymentRequest;
use NoCustPay\Site;

$client = new Client('your-api-key');
$site = Site::fingerprint('https://shop.example/');

$payment = $client->createPayment(
    (new CreatePaymentRequest('Jane Doe', 'jane@example.com', '25.00', 'USD'))
        ->withDescription('Order #42')
        ->withSuccessUrl('https://shop.example/nocustpay/return')
        ->withCancelUrl('https://shop.example/checkout')
        ->withWebhookUrl('https://shop.example/nocustpay/ipn')
        ->withMetadata(['platform' => 'myshop', 'order_id' => '42', 'site' => $site])
);

header('Location: ' . $payment->checkoutUrl());
```

The API key needs the `payments:write` and `payments:read` permissions.

`metadata.site` binds the payment to one installation. `Site::fingerprint($baseUrl)` is the first 16 hex characters of the SHA-256 of the store's base URL, with the scheme and host lowercased and any trailing slash removed (the path is kept). Pass the same fingerprint to `orderReference()` on the webhook and on the return, so a payment created by another store that shares the same NoCustPay account (staging, a second shop) never touches an order here.

## Handle the webhook (IPN)

Verify the signature against the raw request body, find the order the payment belongs to, then let `Confirmation::decide()` say what to do with it.

```php
use NoCustPay\Confirmation;
use NoCustPay\Exception\InvalidSignature;
use NoCustPay\OrderState;
use NoCustPay\Site;
use NoCustPay\Webhook;

$site = Site::fingerprint('https://shop.example/');

try {
    $event = Webhook::verify(
        file_get_contents('php://input'),
        $_SERVER['HTTP_X_WEBHOOK_SIGNATURE'] ?? null,
        $webhookSecret
    );
} catch (InvalidSignature $e) {
    http_response_code(401);
    exit('Invalid signature');
}

$payment = $event->payment();
$orderId = $payment->orderReference('myshop', 'order_id', $site);
if ($orderId === null) {
    http_response_code(200);
    exit('Ignored');
}

$order = find_order($orderId);
if ($order === null) {
    http_response_code(404);
    exit('Order not found');
}

$orderState = new OrderState(
    $order->currency,           // order currency
    $order->total,              // amount due, decimal string
    $order->isPaid(),           // order already paid
    $order->isCancelled(),      // order cancelled or closed
    $order->transactionId === $payment->id() // this payment id already recorded on the order
);

$decision = Confirmation::decide($payment, $orderState);

if ($decision->note() !== null) {
    // add $decision->note() to the order
}
if ($decision->marksPaid()) {
    // reopen the order first when $decision->reopensOrder(), then mark it paid
    // and record $payment->id() as its transaction id
}

http_response_code(200);
exit('OK');
```

`orderReference()` returns null when the payment was created by another platform or another site (or the key is missing); answer those with 200 so NoCustPay stops retrying. `Decision::type()` is one of `NONE`, `ALREADY_APPLIED`, `DUPLICATE`, `MISMATCH`, `MARK_PAID`, `HOLD` or `NOTE_ONLY`. Record the payment id as the order's transaction id only when `$decision->marksPaid()` is true, so a repeated delivery resolves to `ALREADY_APPLIED`. `HOLD`, `MISMATCH`, `DUPLICATE` and `NOTE_ONLY` only add the note and return 200; an underpaid payment is not recorded, so its later `paid` event can still complete the order. An underpaid payment on a cancelled order is `NOTE_ONLY`, and an unknown or empty status is `NONE`.

## Handle the customer return

Run the same decision from the return URL, using the payment's live status instead of trusting the query string. Only act when the payment belongs to the order named in the return URL.

```php
$orderIdFromUrl = (string) ($_GET['order_id'] ?? '');

try {
    $payment = $client->getPayment((string) ($_GET['payment_id'] ?? ''));
} catch (NoCustPay\Exception\NoCustPayException $e) {
    redirect_to_thank_you_page($orderIdFromUrl);
}

if ($orderIdFromUrl === '' || $payment->orderReference('myshop', 'order_id', $site) !== $orderIdFromUrl) {
    redirect_to_thank_you_page($orderIdFromUrl);
}

$order = find_order($orderIdFromUrl);
$orderState = new OrderState(
    $order->currency,
    $order->total,
    $order->isPaid(),
    $order->isCancelled(),
    $order->transactionId === $payment->id()
);

$decision = Confirmation::decide($payment, $orderState);
// apply $decision exactly as the webhook does, then:
redirect_to_thank_you_page($orderIdFromUrl);
```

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
