<?php

namespace App\Handlers;

use App\Actions\AddCustomer;
use App\Clients\Shopify\Client;

class CustomerHandler
{
    public function __construct(private AddCustomer $addCustomer, private Client $shopifyClient) {}

    public function handle(string $shopName, array $customer, string $topic): void
    {
        $customerInfo = $this->shopifyClient->getCustomerDetails($customer['id']);
        $tags = array_map('trim', $customerInfo['tags']);

        $lvlFound = null;
        $levels = ['lvl1', 'lvl2', 'lvl3', 'lvl4', 'lvl5'];

        foreach ($tags as $tag) {
            if (in_array($tag, $levels)) {
                $lvlFound = $tag;
                break;
            }
        }
        $customer['level'] = $lvlFound;

        $this->addCustomer->execute($customer);
    }
}
