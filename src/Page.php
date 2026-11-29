<?php

declare(strict_types=1);

namespace NoCustPay;

use Closure;
use Generator;

/**
 * @template T
 */
final class Page
{
    /** @var list<T> */
    private array $data;

    private ?string $nextCursor;

    /** @var Closure(string): Page<T> */
    private Closure $fetch;

    /**
     * @param list<T> $data
     * @param Closure(string): Page<T> $fetch
     */
    public function __construct(array $data, ?string $nextCursor, Closure $fetch)
    {
        $this->data = $data;
        $this->nextCursor = $nextCursor;
        $this->fetch = $fetch;
    }

    /**
     * @return list<T>
     */
    public function data(): array
    {
        return $this->data;
    }

    public function nextCursor(): ?string
    {
        return $this->nextCursor;
    }

    public function hasMore(): bool
    {
        return $this->nextCursor !== null;
    }

    /**
     * @return Generator<int, T, mixed, void>
     */
    public function autoPaginate(): Generator
    {
        $page = $this;
        while (true) {
            foreach ($page->data as $item) {
                yield $item;
            }

            $cursor = $page->nextCursor;
            if ($cursor === null) {
                return;
            }

            $page = ($page->fetch)($cursor);
        }
    }
}
