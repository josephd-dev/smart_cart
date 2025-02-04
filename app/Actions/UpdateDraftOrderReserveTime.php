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
        $customer = $this->getCustomerInfo->execute($customerDraftOrder->customer_shopify_id);

        $draftOrder = $this->shopify->getDraftOrder($customerDraftOrder->order_id);
        $lineItems = [];
        \info('draft order to UpdateDraftOrderReserveTime', ['draft' => $draftOrder]);
        foreach ($draftOrder['line_items'] as $lineItem) {
            $appliedDiscount = null;
            if ($lineItem['applied_discount'] != null) {

                $appliedDiscount = [
                    'description' => '',
                    'value' => (float) $lineItem['applied_discount']['value'],
                    'amount' => $lineItem['applied_discount']['amount'],
                    'valueType' => strtoupper($lineItem['applied_discount']['value_type']),
                    'title' => $lineItem['applied_discount']['title'],
                ];
            }

            $lineItems[] = [
                'variantId' => 'gid://shopify/ProductVariant/' . $lineItem['variant_id'],
                'quantity' => $lineItem['quantity'],
                'appliedDiscount' => $appliedDiscount,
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
