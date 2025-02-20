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
        $draftOrder = $this->shopify->getDraftOrder($customerDraftOrder->order_id);
        foreach ($lineItemsData as $lineItem) {
            if (isset($lineItem['applied_discount']['amountSet'])) {
                unset($lineItem['applied_discount']['amountSet']);
            }
            $lineItems[] = [
                'variantId' => $lineItem['variantId'],
                'quantity' => $lineItem['qty'],
                'appliedDiscount' => $lineItem['applied_discount'],
            ];
        }

        $setting = Setting::first();
        $customerLvl = $customer['lvlFound'];
        $tag = $setting->$customerLvl;
        $reserveInventoryUntil = $draftOrder['reserveInventoryUntil'] ?? now()->addHours($tag)->toIso8601String();

        $draftOrder = [
            'lineItems' => $lineItems,
            'allowDiscountCodesInCheckout' => true,
        ];
        $this->shopify->updateDraftOrder($customerDraftOrder->order_id, $draftOrder);
    }
}
