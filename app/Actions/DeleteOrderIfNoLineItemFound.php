<?php

namespace App\Actions;

use App\Models\DraftOrder;
use App\Models\ActivityLog;
use App\Clients\Shopify\Client;

class DeleteOrderIfNoLineItemFound
{
    public function __construct(private Client $shopify) {}

    public function execute(string $customerId): void
    {
        $customerGid = 'gid://shopify/Customer/' . $customerId;
        $customerDraftOrder = DraftOrder::where('status', 'draft')
            ->where(function ($query) use ($customerId, $customerGid) {
                $query->where('customer_shopify_id', $customerId)
                    ->orWhere('customer_shopify_id', $customerGid);
            })
            ->first();

        $this->shopify->deleteDraftOrder($customerDraftOrder->order_id);
        $customerDraftOrder->delete();

        ActivityLog::create([
            'performer' => 'customer',
            'verb' => 'delete',
            'message' => 'Order # ' . $customerDraftOrder->order_id . ' has been deleted by customer',
            'customer_id' => $customerDraftOrder->customer_shopify_id,
            'order_id' => $customerDraftOrder->order_id,
        ]);
    }
}
