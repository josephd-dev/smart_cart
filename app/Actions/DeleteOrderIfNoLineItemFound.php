<?php

namespace App\Actions;

use App\Clients\Shopify\Client;
use App\Models\ActivityLog;
use App\Models\DraftOrder;

class DeleteOrderIfNoLineItemFound
{
    public function __construct(private Client $shopify) {}

    public function execute(string $customerId): void
    {
        $customerDraftOrder = DraftOrder::where('customer_shopify_id', $customerId)
            ->where('status', 'draft')
            ->first();

        $this->shopify->deleteDraftOrder($customerDraftOrder->order_id);
        $customerDraftOrder->delete();

        ActivityLog::create([
            'performer' => 'customer',
            'verb' => 'delete',
            'customer_id' => $customerDraftOrder->customer_shopify_id,
            'order_id' => $customerDraftOrder->order_id,
        ]);

    }
}
