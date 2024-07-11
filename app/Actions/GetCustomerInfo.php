<?php

namespace App\Actions;

use App\Clients\Shopify\Client;

class GetCustomerInfo
{
    public function __construct(private Client $shopify) {}

    public function execute(string $customerId): array
    {
        $customer = $this->shopify->getCustomerDetails($customerId);
        $tags = array_map('trim', explode(',', $customer['tags']));

        $lvlFound = null;
        $levels = ['lvl1', 'lvl2', 'lvl3', 'lvl4', 'lvl5'];

        foreach ($tags as $tag) {
            if (in_array($tag, $levels)) {
                $lvlFound = $tag;
                break;
            }
        }

        $customer['name'] = $customer['first_name']." ". $customer['last_name'];
        $customer['lvlFound'] = $lvlFound;

        return $customer;
    }
}
