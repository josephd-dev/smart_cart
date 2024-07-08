<?php

namespace App\Actions;

use App\Clients\Shopify\Client;
use App\Models\DraftOrder;
use App\Models\Setting;

class CreateDraftOrder
{
    public function __construct(private Client $shopify) {}

    public function execute(array $requestData, string $customerLvl): bool
    {

        $customerId = 'gid://shopify/Customer/'.$requestData['customerId'];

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
            'purchasingEntity' => ['customerId' => $customerId],
            'lineItems' => $lineItems,
            'reserveInventoryUntil' => now()->addHours($tag)->toIso8601String(),
        ];

        $shopifyDraftOrder = $this->shopify->createDraftOrder($draftOrder);

        if ($shopifyDraftOrder['data']['draftOrderCreate']['draftOrder']['id']) {
            $draftOrder = DraftOrder::create([
                'order_id' => $shopifyDraftOrder['data']['draftOrderCreate']['draftOrder']['id'],
                'customer_shopify_id' => $requestData['customerId'],
                'status' => 'draft',
                'tag' => $tag,
            ]);

            return true;
        }

        return false;
    }
}
