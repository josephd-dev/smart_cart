<?php

namespace App\Actions;

use App\Models\Customer;
use App\Clients\Shopify\Client;

class AddCustomer
{
    public function __construct(private Client $shopify) {}

    public function execute(array $customer): void
    {
        $customerId = $customer['id'];
        $facebookName = $this->shopify->getCustomerMetafields($customerId, ['key' => 'facebook_name'])[0]['value'] ?? null;
        Customer::updateOrCreate(
            ['shopify_id' => $customer['admin_graphql_api_id']],
            [
                'facebook_name' => $facebookName,
                'shopify_name' => $customer['first_name'].' '.$customer['last_name'],
                'level' => $customer['level'] ?? null,
            ]
        );
    }
}
