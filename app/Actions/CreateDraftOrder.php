<?php

namespace App\Actions;

use App\Models\Setting;
use App\Models\DraftOrder;
use App\Clients\Shopify\Client;

class CreateDraftOrder
{
    public function __construct(private Client $shopify) {}

    public function execute(array $lineItemsData, array $customer): DraftOrder
    {
        $customerId = 'gid://shopify/Customer/'.$customer['id'];

        $lineItems = [];

        foreach ($lineItemsData as $lineItem) {
            $lineItems[] = [
                'variantId' => 'gid://shopify/ProductVariant/'.$lineItem['variantId'],
                'quantity' => $lineItem['qty'],
            ];
        }
        $setting = Setting::first();
        $customerLvl = $customer['lvlFound'];
        $tag = $setting->$customerLvl;
        $draftOrder = [
            'purchasingEntity' => ['customerId' => $customerId],
            'lineItems' => $lineItems,
            'tags' => 'smart_cart',
            'allowDiscountCodesInCheckout' => true,
            'reserveInventoryUntil' => now()->addHours($tag)->toIso8601String(),
            'allowDiscountCodesInCheckout' => true,
        ];
        $shopifyDraftOrder = $this->shopify->createDraftOrder($draftOrder);

        return DraftOrder::create([
            'order_id' => $shopifyDraftOrder['data']['draftOrderCreate']['draftOrder']['id'],
            'customer_shopify_id' => $customer['id'],
            'status' => 'draft',
            'tag' => $customerLvl,
        ]);
    }
}
