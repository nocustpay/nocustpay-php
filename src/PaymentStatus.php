<?php

declare(strict_types=1);

namespace NoCustPay;

final class PaymentStatus
{
    public const PENDING = 'pending';
    public const PARTIALLY_PAID = 'partially_paid';
    public const PAID = 'paid';
    public const UNDERPAID = 'underpaid';
    public const OVERPAID = 'overpaid';
    public const EXPIRED = 'expired';
    public const CANCELLED = 'cancelled';
}
