<?php

declare(strict_types=1);

namespace NoCustPay\Service;

use NoCustPay\ApiObject;
use NoCustPay\Data\ReportRangeData;
use NoCustPay\Http\Requester;

final class ReportService
{
    private Requester $requester;

    public function __construct(Requester $requester)
    {
        $this->requester = $requester;
    }

    public function payments(?ReportRangeData $range = null): ApiObject
    {
        return ApiObject::fromArray($this->requester->get('/reports', $range === null ? [] : $range->toArray()));
    }

    public function dashboard(?string $period = null): ApiObject
    {
        return ApiObject::fromArray($this->requester->get('/dashboard', ['period' => $period]));
    }

    public function search(string $query): ApiObject
    {
        return ApiObject::fromArray($this->requester->get('/search', ['q' => $query]));
    }
}
