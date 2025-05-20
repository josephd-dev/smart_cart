<?php

namespace App\Actions;

use Exception;
use Carbon\Carbon;
use App\Models\DraftOrder;
use App\Clients\Shopify\Client;
use App\Events\DraftOrderUpdated;

class UpdateDraftOrder
{
    public function __construct(
        private Client $shopify,
        private MergeDraftOrderLineItems $mergeLineItems,
        private DeleteDraftOrder $deleteDraftOrder
    ) {}

    public function execute(array $lineItemsData, array $shopifyDraftOrder, DraftOrder $customerDraftOrder, array $variantInventories = []): void
    {
        $mergedItems = $this->mergeLineItems->execute($shopifyDraftOrder['lineItems']['edges'], $lineItemsData);
        \info('Merged items: ', $mergedItems);
        if (empty($mergedItems)) {
            $this->deleteDraftOrder->execute($customerDraftOrder->customer_shopify_id);

            return;
        }
        $lineItems = [];
        $expirationDate = $shopifyDraftOrder['reserveInventoryUntil'] ? Carbon::parse($shopifyDraftOrder['reserveInventoryUntil']) : null;
        $now = Carbon::now();
        foreach ($mergedItems as $lineItem) {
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
                    if ($newQuantity > $currentQty && $expirationDate === null || $expirationDate < $now && $newQuantity > $currentQty) {
                        throw new Exception('Your reserve timer has ended. Your items are no longer guaranteed.');
                    }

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
                'name' => $lineItem['name'] ?? $lineItem['product_name'] ?? 'Default Title',
            ];
        }
        $draftOrder = [
            'lineItems' => array_map(function ($item) {
                unset($item['name']);

                return $item;
            }, $lineItems),
            'allowDiscountCodesInCheckout' => true,
        ];
        if ($expirationDate === null || $expirationDate < $now) {
            $draftOrder['reserveInventoryUntil'] = null;
        }
        $this->shopify->updateDraftOrder($customerDraftOrder->order_id, $draftOrder);

        event(new DraftOrderUpdated($customerDraftOrder, $lineItems));
    }
}
