<?php

declare(strict_types=1);

namespace NoCustPay\Service;

use NoCustPay\Customer;
use NoCustPay\Data\CreateCustomerData;
use NoCustPay\Data\UpdateCustomerData;
use NoCustPay\Http\Requester;
use NoCustPay\Page;

final class CustomerService
{
    private Requester $requester;

    public function __construct(Requester $requester)
    {
        $this->requester = $requester;
    }

    /**
     * @return Page<Customer>
     */
    public function all(?string $search = null, ?string $cursor = null): Page
    {
        return $this->requester->page('/customers', ['search' => $search, 'cursor' => $cursor], [Customer::class, 'fromArray']);
    }

    public function create(CreateCustomerData $customer): Customer
    {
        return Customer::fromArray($this->requester->post('/customers', $customer->toArray()));
    }

    public function retrieve(string $id): Customer
    {
        return Customer::fromArray($this->requester->get($this->pathOf($id)));
    }

    public function update(string $id, UpdateCustomerData $changes): Customer
    {
        return Customer::fromArray($this->requester->patch($this->pathOf($id), $changes->toArray()));
    }

    public function delete(string $id): void
    {
        $this->requester->delete($this->pathOf($id));
    }

    private function pathOf(string $id): string
    {
        return '/customers/' . rawurlencode($id);
    }
}
