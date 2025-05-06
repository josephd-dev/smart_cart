<?php

namespace App\Actions;

use App\Models\Customer;
use App\Models\DraftOrder;
use App\Clients\Shopify\Client;
use App\Events\DraftOrderCreated;
use App\Exceptions\StockAvailabilityException;

class CreateDraftOrder
{
    public function __construct(private Client $shopify) {}

    public function execute(array $lineItemsData, Customer $customer, array $variantInventories = []): DraftOrder
    {
        \info('Creating draft order for customer: ', [$customer, $lineItemsData, $variantInventories]);
        $lineItems = [];
        foreach ($lineItemsData as $lineItem) {
            \info('Processing line item: ', [$lineItem]);
            foreach ($variantInventories as $variantInventory) {
                if ($lineItem['variantId'] !== $variantInventory['variant_id']) {
                    continue;
                }
                $availableQty = $variantInventory['inventory_quantity'];

                if ($availableQty <= 0) {
                    throw new StockAvailabilityException("Product '{$lineItem['product_name']}' is out of stock.", $lineItem);
                }

                $lineItems[] = [
                    'name' => $lineItem['name'],
                    'variantId' => $lineItem['variantId'],
                    'quantity' => $availableQty < $lineItem['qty'] ? $availableQty : $lineItem['qty'],
                ];
            }
        }
        \info('Line items for draft order: ', [$lineItems]);

        $tag = (int) $customer->getCustomerLevelSetting();
        \info('Customer level tag: ', [$tag]);
        $draftOrder = [
            'purchasingEntity' => ['customerId' => $customer->shopify_id],
            'lineItems' => array_map(function ($item) {
                unset($item['name']);

                return $item;
            }, $lineItems),
            'tags' => 'smart_cart',
            'reserveInventoryUntil' => now()->addHours($tag)->toIso8601String(),
            'allowDiscountCodesInCheckout' => true,
        ];
        \info('Draft order data: ', [$draftOrder]);
        $shopifyDraftOrder = $this->shopify->createDraftOrder($draftOrder);

        \info('Draft order created: ', [$shopifyDraftOrder]);
        $newDraftOrder = DraftOrder::create([
            'order_id' => $shopifyDraftOrder['draftOrder']['id'],
            'customer_shopify_id' => $customer->shopify_id,
            'status' => 'draft',
            'tag' => $customer->level,
        ]);
        event(new DraftOrderCreated($newDraftOrder, $lineItemsData));

        return $newDraftOrder;
    }
}
