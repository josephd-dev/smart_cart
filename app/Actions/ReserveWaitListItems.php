<?php

namespace App\Actions;

use App\Models\WaitList;
use App\Models\DraftOrder;
use App\Clients\Shopify\Client;
use App\Exceptions\StockAvailabilityException;

class ReserveWaitListItems
{
    public function __construct(
        private Client $shopifyClient,
        private ManageDraftOrder $manageDraftOrder,
    ) {}

    public function execute(WaitList $waitlist): void
    {
        try {
            $customer = $waitlist->customer;
            $productGid = 'gid://shopify/Product/'.$waitlist->shopify_product_id;
            $productDetails = $this->shopifyClient->getProduct($productGid);

            /**
             * Check if the variant of the product has available inventory.
             * If the inventory quantity is 0 or less, exit early to prevent unnecessary processing.
             *
             * Note: We perform this inventory check here to avoid additional API calls
             * in subsequent actions when inventory is unavailable.
             *
             * @var array $productVariant The first variant from the product's variants nodes
             *
             * @return void|null Returns early if inventory is insufficient
             */
            $productVariant = $productDetails['variants']['nodes'][0];
            if (($productVariant['inventoryQuantity'] ?? 0) <= 0) {
                return;
            }

            $lineItems = [[
                'variantId' => $productVariant['id'],
                'qty' => 1,
                'name' => $productVariant['title'],
                'product_name' => $productDetails['title'],
                'add' => true,
            ]];

            $existingDraftOrder = DraftOrder::where('customer_shopify_id', $customer->shopify_id)->where('status', 'draft')->latest()->first();
            $shopifyDraftOrder = $existingDraftOrder
                ? $this->shopifyClient->getDraftOrder($existingDraftOrder->order_id)
                : null;
            $this->manageDraftOrder->execute($lineItems, $existingDraftOrder, $shopifyDraftOrder, $customer);
            $waitlist->delete();
        } catch (\Exception|StockAvailabilityException $e) {
            logger()->error($e->getMessage());
        } catch (\Throwable $e) {
            logger()->error($e->getMessage());
        }
    }
}
