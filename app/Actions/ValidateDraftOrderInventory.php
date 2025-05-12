<?php

namespace App\Actions;

use App\Clients\Shopify\Client;
use App\Exceptions\StockAvailabilityException;

class ValidateDraftOrderInventory
{
    public function __construct(private Client $shopifyClient) {}

    /**
     * Check stock availability for product variants.
     */
    public function execute(array $lineItems, ?array $shopifyDraftOrder): array
    {
        \info('The line items for reservation are ', ['lineItems' => $lineItems]);
        $availableInventory = [];
        foreach ($lineItems as &$lineItem) {
            $variantId = $lineItem['variantId'];
            if ($shopifyDraftOrder) {
                foreach ($shopifyDraftOrder['lineItems']['edges'] as $existingItem) {
                    $existingVariantId = $existingItem['node']['variant']['id'];
                    \info('The shopify variant id is '.$variantId.' and the variant in order id is '.$existingVariantId);
                    if ($variantId !== $existingVariantId) {
                        continue;
                    }
                    $existingQty = $existingItem['node']['quantity'];
                    $stockLeft = $existingItem['node']['variant']['inventoryQuantity'];
                    $requestedQty = (isset($lineItem['add']) && $lineItem['add']) ? $lineItem['qty'] + $existingQty : $lineItem['qty'];
                    $item['currentQuantity'] = $existingQty;
                    \info('The current quantity is '.$existingQty.' The requested quantity is '.$requestedQty.' The stock left is '.$stockLeft);
                    if ($requestedQty > $existingQty && $requestedQty > $stockLeft && $stockLeft <= 0) {
                        $productName = $existingItem['node']['title'];

                        throw new StockAvailabilityException("Product '{$productName}' is out of stock.", $lineItem);
                    }
                }
            }
            $shopifyVariant = $this->shopifyClient->getProductVariant($variantId);
            $availableQuantity = $shopifyVariant['inventoryQuantity'];

            $availableInventory[] = [
                'variant_id' => $variantId,
                'status' => $availableQuantity > 0,
                'inventory_quantity' => $availableQuantity,
            ];
        }
        unset($lineItem);

        return ['inventories' => $availableInventory];
    }
}
