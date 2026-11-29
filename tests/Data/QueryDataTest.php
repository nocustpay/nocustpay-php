<?php

declare(strict_types=1);

namespace NoCustPay\Tests\Data;

use NoCustPay\Data\ListInvoicesData;
use NoCustPay\Data\ListPaymentsData;
use NoCustPay\Data\ReportRangeData;
use PHPUnit\Framework\TestCase;

final class QueryDataTest extends TestCase
{
    public function test_payment_filters_start_empty_and_stay_immutable(): void
    {
        $base = ListPaymentsData::make();
        $filtered = $base->withSearch('ada')->withStatuses('paid', 'overpaid')->withNetwork('bsc')->withCoin('usdt')->onlyNeedingReview()->withCursor('c1');

        self::assertSame([], $base->toArray());
        self::assertSame([
            'search' => 'ada',
            'status' => ['paid', 'overpaid'],
            'network' => 'bsc',
            'coin' => 'usdt',
            'needs_review' => true,
            'cursor' => 'c1',
        ], $filtered->toArray());
    }

    public function test_invoice_filters_start_empty_and_stay_immutable(): void
    {
        $base = ListInvoicesData::make();
        $filtered = $base->withSearch('INV-1')->withStatuses('open')->onlyOverdue()->withCursor('c1');

        self::assertSame([], $base->toArray());
        self::assertSame(['search' => 'INV-1', 'status' => ['open'], 'overdue' => true, 'cursor' => 'c1'], $filtered->toArray());
    }

    public function test_report_range_starts_empty_and_stays_immutable(): void
    {
        $base = ReportRangeData::make();
        $range = $base->from('2026-01-01')->to('2026-01-31')->withGranularity('week');

        self::assertSame([], $base->toArray());
        self::assertSame(['from' => '2026-01-01', 'to' => '2026-01-31', 'granularity' => 'week'], $range->toArray());
    }
}
