<?php

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use NoCustPay\Exception\InvalidSignature;
use NoCustPay\Webhook;

header('Content-Type: application/json');

try {
    $event = Webhook::receive('whsec_test');
    echo json_encode(['event' => $event->event(), 'payment' => $event->payment()->id()]);
} catch (InvalidSignature $exception) {
    http_response_code(401);
    echo json_encode(['error' => $exception->getMessage()]);
}
