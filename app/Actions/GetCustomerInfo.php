<?php

namespace App\Actions;

use App\Clients\Shopify\Client;

class GetCustomerInfo
{
    public function __construct(private Client $shopify) {}

    public function execute(string $customerId): array
    {
        // FIXME: We have started to handle customer webhook, so no need to get here we can also sync in. It will save us time when processing the request.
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
        $customer['name'] = $customer['first_name'].' '.$customer['last_name'];
        $customer['lvlFound'] = $lvlFound;

        return $customer;
    }
}
