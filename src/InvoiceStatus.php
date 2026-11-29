<?php

declare(strict_types=1);

namespace NoCustPay;

final class InvoiceStatus
{
    public const DRAFT = 'draft';
    public const OPEN = 'open';
    public const PAID = 'paid';
    public const VOID = 'void';
}
