<?php

namespace App\Actions;

use App\Models\Customer;
use App\Clients\Shopify\Client;
use Symfony\Component\Console\Helper\ProgressBar;

class SyncCustomers
{
    public function __construct(private Client $shopify) {}

    public function execute(?ProgressBar $progressBar = null): void
    {
        $customers = $this->shopify->getCustomerIdsWithFacebookNames();
        foreach ($customers as $customer) {
            $progressBar?->advance();
            Customer::updateOrCreate(['shopify_id' => $customer['id']], ['name' => $customer['facebook_name']]);
        }
        $progressBar?->finish();
    }
}
