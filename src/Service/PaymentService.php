<?php

declare(strict_types=1);

namespace NoCustPay\Service;

use NoCustPay\BulkResult;
use NoCustPay\Data\ListPaymentsData;
use NoCustPay\Http\Requester;
use NoCustPay\Page;
use NoCustPay\Payment;

final class PaymentService
{
    private Requester $requester;

    public function __construct(Requester $requester)
    {
        $this->requester = $requester;
    }

    /**
     * @return Page<Payment>
     */
    public function all(?ListPaymentsData $filters = null): Page
    {
        return $this->requester->page('/payments', $filters === null ? [] : $filters->toArray(), [Payment::class, 'fromArray']);
    }

    public function retrieve(string $id): Payment
    {
        return Payment::fromArray($this->requester->get('/payments/' . rawurlencode($id)));
    }

    /**
     * @param array<array-key, string> $ids
     */
    public function cancel(array $ids): BulkResult
    {
        return BulkResult::fromArray($this->requester->post('/payments/cancel', ['ids' => array_values($ids)]), 'cancelled');
    }

    /**
     * @param array<array-key, string> $ids
     */
    public function review(array $ids, bool $markPaid): BulkResult
    {
        return BulkResult::fromArray($this->requester->post('/payments/review', ['ids' => array_values($ids), 'mark_paid' => $markPaid]), 'reviewed');
    }

    /**
     * @param array<array-key, string> $ids
     */
    public function delete(array $ids): BulkResult
    {
        return BulkResult::fromArray($this->requester->post('/payments/delete', ['ids' => array_values($ids)]), 'deleted');
    }
}
