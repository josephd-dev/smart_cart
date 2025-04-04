<?php

namespace App\Actions;

use App\Models\Setting;
use App\Models\DraftOrder;
use App\Clients\Shopify\Client;

class CreateDraftOrder
{
    public function __construct(private Client $shopify) {}

    public function execute(array $lineItemsData, array $customer, array $variantInventories = []): DraftOrder
    {
        $lineItems = [];

        if (! empty($variantInventories)) {
            foreach ($lineItemsData as $lineItem) {
                foreach ($variantInventories as $variantInventory) {
                    if ($lineItem['variantId'] !== $variantInventory['variant_id']) {
                        continue;
                    }
                    $availableQty = $variantInventory['inventory_quantity'];
                    $lineItems[] = [
                        'variantId' => $lineItem['variantId'],
                        'quantity' => $availableQty < $lineItem['qty'] ? $availableQty : $lineItem['qty'],
                    ];
                }
            }
        } else {
            foreach ($lineItemsData as $lineItem) {
                $lineItems[] = [
                    'variantId' => $lineItem['variantId'],
                    'quantity' => $lineItem['qty'],
                ];
            }
        }
        $setting = Setting::first();
        $customerLvl = $customer['lvlFound'];
        $tag = $setting->$customerLvl;
        $draftOrder = [
            'purchasingEntity' => ['customerId' => $customer['id']],
            'lineItems' => $lineItems,
            'tags' => 'smart_cart',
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
