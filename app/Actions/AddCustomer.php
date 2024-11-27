<?php

namespace App\Actions;

use App\Clients\Shopify\Client;
use App\Models\FacebookCustomer;

class AddCustomer
{
    public function __construct(private Client $shopify) {}

    public function execute(array $customer): void
    {
        $customerId = $customer['id'];
        $facebookName = $this->shopify->getCustomerMetafields($customerId, ['key' => 'facebook_name'])[0]['value'] ?? null;

        FacebookCustomer::updateOrCreate(
            ['shopify_id' => $customerId],
            [
                'name' => $facebookName,
            ]
        );
        \info('The facebook customer update', ['facebookName' => $facebookName]);
    }
}
