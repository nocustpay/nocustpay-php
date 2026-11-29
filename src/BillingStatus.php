<?php

declare(strict_types=1);

namespace NoCustPay;

final class BillingStatus
{
    public const HEALTHY = 'healthy';
    public const LOW = 'low';
    public const ON_CREDIT = 'on_credit';
    public const PAUSED = 'paused';
}
