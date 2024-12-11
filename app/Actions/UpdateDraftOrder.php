<?php

namespace App\Actions;

use App\Models\Setting;
use App\Models\DraftOrder;
use App\Clients\Shopify\Client;

class UpdateDraftOrder
{
    public function __construct(private Client $shopify) {}

    public function execute(array $lineItemsData, array $customer, DraftOrder $customerDraftOrder): void
    {
        $lineItems = [];

        foreach ($lineItemsData as $lineItem) {

            $lineItems[] = [
                'variantId' => 'gid://shopify/ProductVariant/'.$lineItem['variantId'],
                'quantity' => $lineItem['qty'],
                'appliedDiscount' => $lineItem['applied_discount'],
            ];
        }

        $setting = Setting::first();
        $customerLvl = $customer['lvlFound'];
        $tag = $setting->$customerLvl;

        $draftOrder = [
            'lineItems' => $lineItems,
            'reserveInventoryUntil' => now()->addHours($tag)->toIso8601String(),
            'allowDiscountCodesInCheckout' => true,
        ];

        $this->shopify->updateDraftOrder($customerDraftOrder->order_id, $draftOrder);
    }
}
