<?php

namespace App\Actions;

use App\Clients\Shopify\Client;

class ValidateDraftOrderInventory
{
    public function __construct(private Client $shopifyClient) {}

    /**
     * Check stock availability for product variants.
     */
    public function execute(array $lineItems, ?array $shopifyDraftOrder): array
    {

        $availableInventory = [];
        foreach ($lineItems as &$lineItem) {
            $variantId = $lineItem['variantId'];
            $requestedQty = $lineItem['qty'];

            if ($shopifyDraftOrder) {
                foreach ($shopifyDraftOrder['lineItems']['edges'] as $existingItem) {
                    $existingVariantId = $existingItem['node']['variant']['id'];
                    if ($variantId === $existingVariantId) {
                        $existingQty = $existingItem['node']['quantity'];
                        $stockLeft = $existingItem['node']['variant']['inventoryQuantity'];

                        $item['currentQuantity'] = $existingQty;

                        if ($requestedQty > $existingQty && $stockLeft <= 0) {
                            $productName = $existingItem['node']['title'];

                            return [
                                'status' => false,
                                'error' => true,
                                'message' => "Product '{$productName}' is out of stock.",
                            ];
                        }
                    }
                }
            }
            $shopifyVariant = $this->shopifyClient->getProductVariant($variantId);
            $availableQuantity = $shopifyVariant['inventoryQuantity'];

            $availableInventory[] = [
                'variant_id' => $variantId,
                'inventory_quantity' => $availableQuantity,
            ];
        }
        unset($lineItem);

        return ['status' => true, 'inventories' => $availableInventory];
    }
}
