<?php

namespace App\Actions;

class MergeDraftOrderLineItems
{
    /**
     * Merge existing and new line items by variant ID, updating quantity accordingly.
     *
     * @param  array  $existingLineItems  Shopify draft order line items (edges format)
     * @param  array  $newLineItems  Line items to add in format: [['variantId' => ..., 'qty' => ...]]
     * @return array Merged line items ready for UpdateDraftOrder
     */
    public function execute(array $existingLineItems, array $newLineItems): array
    {
        $lineItemsMap = [];

        // Step 1: Add existing items
        foreach ($existingLineItems as $edge) {
            $node = $edge['node'];
            $variantId = $node['variant']['id'];
            $quantity = $node['quantity'];
            $appliedDiscount = $node['appliedDiscount'] ?? null;

            $lineItemsMap[$variantId] = [
                'variantId' => $variantId,
                'qty' => $quantity,
                'applied_discount' => $appliedDiscount,
            ];
        }

        // Step 2: Merge new items
        foreach ($newLineItems as $newItem) {
            $variantId = $newItem['variantId'];
            $qty = $newItem['qty'];

            if (isset($lineItemsMap[$variantId])) {
                $lineItemsMap[$variantId]['qty'] += $qty;
            } else {
                $lineItemsMap[$variantId] = [
                    'variantId' => $variantId,
                    'qty' => $qty,
                ];
            }
        }

        return array_values($lineItemsMap);
    }
}
