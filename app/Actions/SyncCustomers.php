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

            $tags = array_map('trim', $customer['tags']);
            $lvlFound = null;
            $levels = ['lvl1', 'lvl2', 'lvl3', 'lvl4', 'lvl5'];

            foreach ($tags as $tag) {
                if (in_array($tag, $levels)) {
                    $lvlFound = $tag;
                    break;
                }
            }
            $customer['level'] = $lvlFound;
            Customer::updateOrCreate(['shopify_id' => $customer['id'],
            ], ['facebook_name' => $customer['facebook_name'],
                'shopify_name' => $customer['firstName'].' '.$customer['lastName'],
                'level' => $customer['level'] ?? null,
            ]);
        }
        $progressBar?->finish();
    }
}
