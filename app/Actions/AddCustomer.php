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
        if (! $facebookName) {
            \info('No facebook name found for customer', ['customerId' => $customerId]);
            $this->deleteCustomer($customerId);

            return;
        }
        FacebookCustomer::updateOrCreate(
            ['shopify_id' => $customerId],
            [
                'name' => $facebookName,
            ]
        );
        \info('The facebook customer update', ['facebookName' => $facebookName]);
    }

    private function deleteCustomer(int $customerId): void
    {
        $facebookCustomer = FacebookCustomer::where('shopify_id', $customerId)->first();
        if (! $facebookCustomer) {
            return;
        }
        $facebookCustomer->delete();
    }
}
