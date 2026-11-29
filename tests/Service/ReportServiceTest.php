<?php

declare(strict_types=1);

namespace NoCustPay\Tests\Service;

use NoCustPay\Client;
use NoCustPay\DashboardPeriod;
use NoCustPay\Data\ReportRangeData;
use NoCustPay\ReportGranularity;
use NoCustPay\Tests\FakeTransport;
use PHPUnit\Framework\TestCase;

final class ReportServiceTest extends TestCase
{
    public function test_payments_sends_the_range(): void
    {
        $transport = FakeTransport::respondingWithData([
            'range' => ['from' => '2026-09-28', 'to' => '2026-10-04', 'granularity' => 'week', 'days' => 7],
            'kpis' => ['volume' => ['current' => '1240.50']],
            'series' => [['bucket' => '2026-09-28', 'volume' => '152.00']],
        ]);

        $report = (new Client('key', Client::DEFAULT_BASE_URL, $transport))->reports->payments(
            ReportRangeData::make()->from('2026-09-28')->to('2026-10-04')->withGranularity(ReportGranularity::WEEK)
        );

        self::assertSame('GET', $transport->lastRequest()->method());
        self::assertSame(
            'https://api.nocustpay.com/v1/reports?from=2026-09-28&to=2026-10-04&granularity=week',
            $transport->lastRequest()->url()
        );
        self::assertSame('1240.50', $report->get('kpis.volume.current'));
        self::assertSame('152.00', $report->get('series.0.volume'));
        self::assertSame(7, $report['range']['days']);
        self::assertSame('none', $report->get('kpis.missing', 'none'));
    }

    public function test_payments_without_a_range_has_no_query_string(): void
    {
        $transport = FakeTransport::respondingWithData([]);

        (new Client('key', Client::DEFAULT_BASE_URL, $transport))->reports->payments();

        self::assertSame('https://api.nocustpay.com/v1/reports', $transport->lastRequest()->url());
    }

    public function test_dashboard_sends_the_period(): void
    {
        $transport = FakeTransport::respondingWithData(['attention' => ['pending_count' => 1], 'setup' => ['wallet' => true]]);

        $dashboard = (new Client('key', Client::DEFAULT_BASE_URL, $transport))->reports->dashboard(DashboardPeriod::WEEK);

        self::assertSame('GET', $transport->lastRequest()->method());
        self::assertSame('https://api.nocustpay.com/v1/dashboard?period=7d', $transport->lastRequest()->url());
        self::assertSame(1, $dashboard->get('attention.pending_count'));
        self::assertTrue($dashboard->get('setup.wallet'));
    }

    public function test_dashboard_without_a_period_has_no_query_string(): void
    {
        $transport = FakeTransport::respondingWithData([]);

        (new Client('key', Client::DEFAULT_BASE_URL, $transport))->reports->dashboard();

        self::assertSame('https://api.nocustpay.com/v1/dashboard', $transport->lastRequest()->url());
    }

    public function test_search_sends_the_term_as_q(): void
    {
        $transport = FakeTransport::respondingWithData(['payments' => [['id' => 'p1', 'title' => 'Ada Lovelace']], 'wallets' => []]);

        $results = (new Client('key', Client::DEFAULT_BASE_URL, $transport))->reports->search('order 1042');

        self::assertSame('GET', $transport->lastRequest()->method());
        self::assertSame('https://api.nocustpay.com/v1/search?q=order%201042', $transport->lastRequest()->url());
        self::assertSame('Ada Lovelace', $results->get('payments.0.title'));
        self::assertSame([], $results['wallets']);
    }
}
