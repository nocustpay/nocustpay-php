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

Verify the signature against the raw request body, find the order from the payment's metadata, check the amount and currency yourself, then act on the status.

```php
use NoCustPay\Amount;
use NoCustPay\Exception\InvalidSignature;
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

if ($order->transactionId === $payment->id()) {
    exit('OK');
}

if ($order->isPaid() || $order->isCancelled()) {
    // another payment for an order that is already paid or closed: add a note (refund it if needed), don't change the order
    exit('OK');
}

$matches = strcasecmp($payment->currency(), $order->currency) === 0
    && Amount::equals($payment->amount(), $order->total, $order->currency);

if (! $matches) {
    // add a note: amount/currency does not match, not applied
} elseif ($payment->isPaid() || $payment->isOverpaid()) {
    // mark the order paid and record $payment->id() as its transaction id
} elseif ($payment->isUnderpaid()) {
    // put the order on hold with a note, keep it payable
} elseif ($payment->isExpired() || $payment->isCancelled()) {
    // add a note, the customer can pay again
}

exit('OK');
```

`orderReference($platform, $key, $site)` reads the `metadata` you sent when creating the payment: it returns the value under `$key` (here `order_id`) only when `metadata.platform` and `metadata.site` match, and null otherwise (another platform, another store, or the key is missing). Answer those with 200 so NoCustPay stops retrying.

`Amount::equals()` compares two decimal strings at the currency's precision, so `25.0` equals `25.00` in USD. `isPaid()` is true only for the `paid` status; `overpaid` (more than the amount arrived) is a separate status with `isOverpaid()`, so decide yourself whether it completes the order. `received_amount`, `coin`, `network`, `tx_hash` and `explorer_url` are available for the order note.

NoCustPay may deliver the same event more than once. Record the payment id on the order when you mark it paid and ignore events whose id is already recorded. Do not record an underpaid payment, so its later `paid` event can still complete the order.

## Handle the customer return

Fetch the payment's live status instead of trusting the query string, check that it belongs to the order named in the return URL, then apply it exactly as the webhook does.

```php
$orderIdFromUrl = (string) ($_GET['order_id'] ?? '');

try {
    $payment = $client->getPayment((string) ($_GET['payment_id'] ?? ''));
} catch (NoCustPay\Exception\NoCustPayException $e) {
    redirect_to_thank_you_page($orderIdFromUrl);
}

if ($orderIdFromUrl !== '' && $payment->orderReference('myshop', 'order_id', $site) === $orderIdFromUrl) {
    // same amount/currency check and status handling as the webhook
}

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
