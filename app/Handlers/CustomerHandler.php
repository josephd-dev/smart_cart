<?php

namespace App\Handlers;

use App\Actions\AddCustomer;

class CustomerHandler
{
    public function __construct(private AddCustomer $addCustomer) {}

    public function handle(string $shopName, array $customer, string $topic): void
    {
        $this->addCustomer->execute($customer);
    }
}
