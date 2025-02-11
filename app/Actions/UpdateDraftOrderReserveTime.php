<?php

namespace App\Actions;

use App\Models\Setting;
use App\Models\DraftOrder;
use App\Clients\Shopify\Client;

class UpdateDraftOrderReserveTime
{
    public function __construct(private Client $shopify, private GetCustomerInfo $getCustomerInfo) {}

    public function execute(DraftOrder $customerDraftOrder): void
    {
        \info("UpdateDraftOrderReserveTime");
        $customer = $this->getCustomerInfo->execute($customerDraftOrder->customer_shopify_id);

        $draftOrder = $this->shopify->getDraftOrder($customerDraftOrder->order_id);
        $lineItems = [];
        foreach ($draftOrder['lineItems']['edges'] as $lineItem) {
            $appliedDiscount = null;
            if ($lineItem['node']['appliedDiscount'] != null) {
                if (isset($lineItem['node']['appliedDiscount']['amountSet'])) {
                    unset($lineItem['node']['appliedDiscount']['amountSet']);
                }
                $appliedDiscount = [
                    'description' => '',
                    'value' => (float) $lineItem['node']['appliedDiscount']['value'],
                    'amount' => $lineItem['node']['appliedDiscount']['amount'],
                    'valueType' => strtoupper($lineItem['node']['appliedDiscount']['value_type']),
                    'title' => $lineItem['node']['appliedDiscount']['title'],
                ];
            }

            $lineItems[] = [
                'variantId' => $lineItem['node']['variant']['id'],
                'quantity' => $lineItem['node']['quantity'],
                'appliedDiscount' => $appliedDiscount,
            ];
            \info("lineItem UpdateDraftOrderReserveTime", [
                'variantId' => $lineItem['node']['variant']['id'],
                'quantity' => $lineItem['node']['quantity'],
                'appliedDiscount' => $appliedDiscount,
            ]);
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
