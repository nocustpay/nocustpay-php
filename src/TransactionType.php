<?php

declare(strict_types=1);

namespace NoCustPay;

final class TransactionType
{
    public const FEE = 'fee';
    public const FEE_ADJUSTMENT = 'fee_adjustment';
    public const TOP_UP = 'top_up';
    public const TOP_UP_BONUS = 'top_up_bonus';
    public const SIGNUP_BONUS = 'signup_bonus';
    public const SIGNUP_BONUS_EXPIRY = 'signup_bonus_expiry';
}
