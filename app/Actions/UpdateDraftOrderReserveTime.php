<?php

namespace App\Actions;

use App\Models\Customer;
use App\Models\DraftOrder;
use App\Clients\Shopify\Client;

class UpdateDraftOrderReserveTime
{
    public function __construct(private Client $shopify) {}

    public function execute(DraftOrder $customerDraftOrder, ?array $shopifyDraftOrder = []): void
    {
        \info('UpdateDraftOrderReserveTime');
        $customer = Customer::where('shopify_id', $customerDraftOrder->customer_shopify_id)->first();

        $lineItems = [];
        foreach ($shopifyDraftOrder['lineItems']['edges'] as $lineItem) {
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
        }

        $tag = (int) $customer->getCustomerLevelSetting();
        $draftOrder = [
            'lineItems' => $lineItems,
            'reserveInventoryUntil' => now()->addHours($tag)->toIso8601String(),
            'allowDiscountCodesInCheckout' => true,
        ];

        $this->shopify->updateDraftOrder($customerDraftOrder->order_id, $draftOrder);
    }
}
