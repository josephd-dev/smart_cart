<?php

namespace App\Actions;

use App\Clients\Shopify\Client;
use App\Models\FacebookCustomer;

class CreateFacebookCustomer
{
    public function __construct(private Client $shopifyClient) {}

    public function execute(array $customer): FacebookCustomer
    {
        $facebookCustomer = FacebookCustomer::updateOrCreate(['shopify_id' => $customer['shopify_id']], $customer);
        $metafields = [
            [
                'key' => 'facebook_name',
                'namespace' => 'custom',
                'ownerId' => "gid://shopify/Customer/{$customer['shopify_id']}",
                'type' => 'single_line_text_field',
                'value' => $customer['name'],
            ],
        ];

        $this->shopifyClient->setMetaFields($metafields);

        return $facebookCustomer;
    }
}
