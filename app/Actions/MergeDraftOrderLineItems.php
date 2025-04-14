<?php

namespace App\Actions;

class MergeDraftOrderLineItems
{
    public function execute(array $existingLineItems, array $newLineItems): array
    {
        \info('Existing Items', ['old' => $existingLineItems]);
        \info('New Items', ['new' => $newLineItems]);

        // Step 1: Map existing items
        $existingMap = [];
        foreach ($existingLineItems as $edge) {
            $node = $edge['node'];
            $variantId = $node['variant']['id'];
            $existingMap[$variantId] = [
                'variantId' => $variantId,
                'qty' => $node['quantity'],
                'currentQuantity' => $node['quantity'],
                'name' => $node['name'] ?? $node['title'] ?? '',
                'price' => $node['variant']['price'] ?? null,
                'applied_discount' => $node['appliedDiscount'] ?? null,
            ];
        }

        // Step 2: Map new items
        $newMap = [];
        foreach ($newLineItems as $item) {
            $variantId = $item['variantId'];
            $newMap[$variantId] = [
                'variantId' => $variantId,
                'qty' => $item['qty'],
                'name' => $item['name'] ?? '',
                'product_name' => $item['product_name'] ?? '',
                'applied_discount' => $item['applied_discount'] ?? null,
            ];
        }

        $finalMap = [];

        // Step 3: Process existing items
        foreach ($existingMap as $variantId => $existingItem) {
            if (isset($newMap[$variantId])) {
                $newQty = $newMap[$variantId]['qty'];

                if ($newQty > 0) {
                    // Update quantity
                    $finalMap[$variantId] = [
                        'variantId' => $variantId,
                        'qty' => $newQty,
                        'currentQuantity' => $existingItem['qty'],
                        'name' => $existingItem['name'],
                        'price' => $existingItem['price'],
                        'applied_discount' => $existingItem['applied_discount'],
                    ];
                }
                // If qty == 0, don't add to finalMap (i.e., remove)
                unset($newMap[$variantId]);
            } else {
                // Keep existing item as is (not updated)
                $finalMap[$variantId] = $existingItem;
            }
        }

        // Step 4: Add new items not in existing
        foreach ($newMap as $variantId => $newItem) {
            if ($newItem['qty'] > 0) {
                $finalMap[$variantId] = [
                    'variantId' => $variantId,
                    'qty' => $newItem['qty'],
                    'currentQuantity' => 0,
                    'name' => $newItem['name'],
                    'price' => null,
                    'applied_discount' => $newItem['applied_discount'],
                ];
            }
        }

        \info('Final Merged Items:', ['final' => $finalMap]);

        return array_values($finalMap);
    }
}
