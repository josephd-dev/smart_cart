<?php

namespace App\Actions;

use App\Clients\Shopify\Client;
use App\Models\DraftOrder;
use App\Models\Setting;

class UpdateDraftOrder
{
    public function __construct(private Client $shopify) {}

    public function execute(array $requestData, string $customerLvl, DraftOrder $customerDraftOrder): bool
    {
        $lineItems = [];

        foreach ($requestData['lineItems'] as $lineItem) {
            $lineItems[] = [
                'variantId' => 'gid://shopify/ProductVariant/'.$lineItem['variantId'],
                'quantity' => $lineItem['qty'],
            ];
        }

        $setting = Setting::first();
        $tag = $setting->$customerLvl;

        $draftOrder = [
            'lineItems' => $lineItems,
            'reserveInventoryUntil' => now()->addHours($tag)->toIso8601String(),
        ];

        $shopifyDraftOrder = $this->shopify->updateDraftOrder($customerDraftOrder->order_id, $draftOrder);

        if (isset($shopifyDraftOrder['data']['draftOrderUpdate']['draftOrder']['id'])) {
            return true;
        }

        return false;
    }
}
