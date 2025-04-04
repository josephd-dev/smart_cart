<?php

namespace App\Actions;

use App\Models\WaitList;
use App\Models\DraftOrder;
use App\Models\ActivityLog;
use App\Clients\Shopify\Client;
use Illuminate\Http\JsonResponse;

class ProcessWaitListItemReservation
{
    public function __construct(
        private Client $shopifyClient,
        private CreateDraftOrder $createDraftOrder,
        private UpdateDraftOrder $updateDraftOrder,
        private MergeDraftOrderLineItems $mergeDraftOrderLineItems,
    ) {}

    public function execute(?DraftOrder $customerDraftOrder, string $customerId, array $customerInfo, array $productDetails, WaitList $waitList): JsonResponse
    {
        $lineItems = [[
            'variantId' => 'gid://shopify/ProductVariant/'.$productDetails['variant_id'],
            'name' => $productDetails['variant_name'],
            'product_name' => $productDetails['product_name'],
            'qty' => 1,
        ]];

        if (! $customerDraftOrder) {
            $draftOrder = $this->createDraftOrder->execute($lineItems, $customerInfo);

            \info('Draft Order Created', [
                'customer_id' => $customerId,
                'order_id' => $draftOrder->order_id,
            ]);

            ActivityLog::create([
                'performer' => 'customer',
                'verb' => 'order created',
                'message' => 'Order created from waitlist for product '.$productDetails['product_name'],
                'customer_id' => $draftOrder['customer_shopify_id'],
                'order_id' => $draftOrder['order_id'],
            ]);

            $waitList->delete();

            return response()->json([
                'error' => false,
                'message' => 'Draft order created successfully',
                'data' => null,
            ]);
        }

        $draftOrder = $this->shopifyClient->getDraftOrder($customerDraftOrder->order_id);
        $isOrderExpired = $draftOrder['reserveInventoryUntil'] < now();

        if (! $isOrderExpired) {
            $existingLineItems = $draftOrder['lineItems']['edges'];
            $mergedLineItems = $this->mergeDraftOrderLineItems->execute($existingLineItems, $lineItems);
            $this->updateDraftOrder->execute($mergedLineItems, $customerInfo, $customerDraftOrder);

            ActivityLog::create([
                'performer' => 'customer',
                'verb' => 'order updated',
                'message' => 'Order updated from waitlist for product '.$productDetails['product_name'],
                'customer_id' => $customerId,
                'order_id' => $customerDraftOrder->order_id,
            ]);

            \info('Draft Order Updated from waitlist product', [
                'customer_id' => $customerId,
                'order_id' => $customerDraftOrder->order_id,
            ]);

            $waitList->delete();

            return response()->json([
                'error' => false,
                'message' => 'Draft order updated successfully',
                'data' => null,
            ]);
        }

        \info('Draft Order Expired', [
            'customer_id' => $customerId,
            'draft_order_id' => $customerDraftOrder->order_id,
        ]);

        return response()->json([
            'error' => true,
            'message' => 'Draft order expired',
            'data' => null,
        ]);
    }
}
