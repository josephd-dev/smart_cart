<?php

namespace App\Handlers;

use App\Models\DraftOrder;
use App\Clients\Shopify\Client;
use App\Events\AdminCreatedDraftOrder;
use App\Actions\CheckSmartCartTagFound;
use App\Actions\UpdateDraftOrderReserveTime;

class DraftOrderCreateHandler
{
    public function __construct(private CheckSmartCartTagFound $checkSmartCartTagFound, private UpdateDraftOrderReserveTime $updateDraftOrderReserveTime, private Client $shopify) {}

    public function handle(string $shopName, array $order): void
    {
        \info('The webhook data is', [$order]);
        $orderExists = DraftOrder::where('order_id', $order['admin_graphql_api_id'])->exists();
        \info('The order exists or not', [$orderExists]);
        if ($orderExists) {
            return;
        }
        if (! $this->checkSmartCartTagFound->execute($order['tags'])) {
            return;
        }

        $customerShopifyId = $order['customer']['admin_graphql_api_id'];
        $shopifyCustomer = $this->shopify->getCustomerDetails($customerShopifyId);

        $lvlFound = null;
        $levels = ['lvl1', 'lvl2', 'lvl3', 'lvl4', 'lvl5'];

        foreach ($shopifyCustomer['tags'] as $tag) {
            if (in_array($tag, $levels)) {
                $lvlFound = $tag;
                break;
            }
        }

        $customer['lvlFound'] = $lvlFound;
        \info('The customer tag is', [$lvlFound, $customer]);
        if ($customer['lvlFound'] != null) {
            $draftOrder = DraftOrder::create([
                'order_id' => $order['admin_graphql_api_id'],
                'customer_shopify_id' => $order['customer']['admin_graphql_api_id'],
                'status' => 'draft',
                'tag' => $lvlFound,
            ]);

            $this->updateDraftOrderReserveTime->execute($draftOrder);

            event(new AdminCreatedDraftOrder($draftOrder, $order));

            return;
        }
    }
}
