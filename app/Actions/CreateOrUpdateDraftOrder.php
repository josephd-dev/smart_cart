<?php

namespace App\Actions;

use App\Clients\Shopify\Client;
use App\Models\DraftOrder;
use App\Models\Setting;

class CreateOrUpdateDraftOrder
{
    public function __construct(private Client $shopify) {}

    public function execute(array $requestData, string $customerLvl): void
    {
        $customerDraftOrder = DraftOrder::where('customer_shopify_id', $requestData['customerId'])
            ->where('status', 'draft')
            ->first();

        if (! $customerDraftOrder) {
            $this->createNewDraftOrder($requestData, $customerLvl);
        }

        $this->updateDraftOrder($requestData, $customerLvl);
    }

    public function createNewDraftOrder(array $requestData, string $customerLvl): void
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
        }
    }

    public function updateDraftOrder($requestData, $customerLvl): void {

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
            'lineItems' => $lineItems,
            'reserveInventoryUntil' => now()->addHours($tag)->toIso8601String(),
        ];

        $shopifyDraftOrder = $this->shopify->updateDraftOrder($draftOrder);

        updateDraftOrder(string $orderId, array $draftOrder);
    }
}
