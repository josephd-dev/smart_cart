<?php

namespace App\Actions;

use App\Models\Setting;
use App\Models\DraftOrder;
use App\Clients\Shopify\Client;

class UpdateDraftOrder
{
    public function __construct(private Client $shopify) {}

    public function execute(array $lineItemsData, array $customer, DraftOrder $customerDraftOrder, array $variantInventories = []): void
    {
        $lineItems = [];
        foreach ($lineItemsData as $lineItem) {
            if (isset($lineItem['applied_discount']['amountSet'])) {
                unset($lineItem['applied_discount']['amountSet']);
            }

            foreach ($variantInventories as $variantInventory) {
                if ($lineItem['variantId'] !== $variantInventory['variant_id']) {
                    continue;
                }
                $availableQty = $variantInventory['inventory_quantity'];
                $lineItems[] = [
                    'variantId' => $lineItem['variantId'],
                    'quantity' => $availableQty < $lineItem['qty'] ? $availableQty + $lineItem['currentQuantity'] : $lineItem['qty'],
                    'appliedDiscount' => $lineItem['applied_discount'] ?? null,
                ];
            }
        }

        $setting = Setting::first();
        $customerLvl = $customer['lvlFound'];
        $tag = $setting->$customerLvl;
        $draftOrder = [
            'lineItems' => $lineItems,
            'allowDiscountCodesInCheckout' => true,
        ];
        $this->shopify->updateDraftOrder($customerDraftOrder->order_id, $draftOrder);
    }
}
