<?php

namespace App\Actions;

use Carbon\Carbon;
use App\Models\DraftOrder;
use App\Clients\Shopify\Client;

class UpdateDraftOrder
{
    public function __construct(private Client $shopify) {}

    public function execute(array $lineItemsData, array $shopifyDraftOrder, DraftOrder $customerDraftOrder, array $variantInventories = []): void
    {
        $lineItems = [];
        foreach ($lineItemsData as $lineItem) {
            $finalQuantity = $lineItem['qty'];

            if (isset($lineItem['applied_discount'])) {
                $applied = $lineItem['applied_discount'];
                unset($applied['amountSet']);

                $lineItem['applied_discount'] = [
                    'description' => '',
                    'value' => (float) $applied['value'],
                    'valueType' => strtoupper($applied['valueType']),
                    'title' => $applied['title'],
                ];
            }

            foreach ($variantInventories as $variantInventory) {
                if ($lineItem['variantId'] === $variantInventory['variant_id']) {
                    $availableQty = $variantInventory['inventory_quantity'];
                    $newQuantity = $lineItem['qty'];
                    $currentQty = $lineItem['currentQuantity'] ?? 0;

                    if ($newQuantity < $currentQty) {
                        $finalQuantity = $newQuantity;
                    } elseif ($newQuantity > $currentQty) {
                        if ($availableQty <= 0) {
                            $finalQuantity = $currentQty;
                        } else {
                            $maxPossibleQuantity = $currentQty + $availableQty;
                            $finalQuantity = min($newQuantity, $maxPossibleQuantity);
                        }
                    } else {
                        $finalQuantity = $newQuantity;
                    }
                    break;
                }
            }
            $lineItems[] = [
                'variantId' => $lineItem['variantId'],
                'quantity' => $finalQuantity,
                'appliedDiscount' => $lineItem['applied_discount'] ?? null,
            ];
        }
        $draftOrder = [
            'lineItems' => $lineItems,
            'allowDiscountCodesInCheckout' => true,
        ];

        $expirationDate = $shopifyDraftOrder['reserveInventoryUntil'] ? Carbon::parse($shopifyDraftOrder['reserveInventoryUntil']) : null;
        $now = Carbon::now();

        if ($expirationDate === null || $expirationDate < $now) {
            $draftOrder['reserveInventoryUntil'] = null;
        }
        $this->shopify->updateDraftOrder($customerDraftOrder->order_id, $draftOrder);
    }
}
