<?php

namespace App\Actions;

use App\Clients\Shopify\Client;
use Symfony\Component\Console\Helper\ProgressBar;

class SyncCustomers
{
    public function __construct(private Client $shopify, private AddCustomer $addCustomer) {}

    public function execute(?ProgressBar $progressBar = null): void
    {
        \info('Start syncing shopify customers...');
        $customers = $this->shopify->getAllCustomers(['fields' => 'id']);
        foreach ($customers as $customer) {
            $progressBar?->advance();
            $this->addCustomer->execute($customer);
        }
        $progressBar?->finish();
    }
}
