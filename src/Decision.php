<?php

declare(strict_types=1);

namespace NoCustPay;

final class Decision
{
    public const NONE = 'none';
    public const ALREADY_APPLIED = 'already_applied';
    public const DUPLICATE = 'duplicate';
    public const MISMATCH = 'mismatch';
    public const MARK_PAID = 'mark_paid';
    public const HOLD = 'hold';
    public const NOTE_ONLY = 'note_only';

    /** @var string */
    private $type;

    /** @var string|null */
    private $note;

    /** @var bool */
    private $reopensOrder;

    public function __construct(string $type, ?string $note = null, bool $reopensOrder = false)
    {
        $this->type = $type;
        $this->note = $note;
        $this->reopensOrder = $reopensOrder;
    }

    public function type(): string
    {
        return $this->type;
    }

    public function marksPaid(): bool
    {
        return $this->type === self::MARK_PAID;
    }

    public function reopensOrder(): bool
    {
        return $this->reopensOrder;
    }

    public function note(): ?string
    {
        return $this->note;
    }
}
