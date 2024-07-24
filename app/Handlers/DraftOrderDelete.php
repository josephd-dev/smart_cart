<?php

namespace App\Handlers;

use App\Models\ActivityLog;
use App\Models\DraftOrder;
use Carbon\Carbon;

class DraftOrderDelete
{
    public function handle(string $shopName, array $order): void
    {
        $orderId = 'gid://shopify/DraftOrder/'.$order['id'];

        $draftOrder = DraftOrder::where('order_id', $orderId)->first();

        if (! $draftOrder) {
            \logger()->info('Order not found when deleting draft order id ', ['order_id' => $order['id']]);

            return;
        }

        DraftOrder::where('order_id', $orderId)
            ->delete();

        $thirtyMinutesAgo = Carbon::now()->subMinutes(30);

        $exists = ActivityLog::where(function ($query) {
            $query->where('performer', 'customer')
                ->orWhere('performer', 'app');
        })
            ->where('verb', 'delete')
            ->where('customer_id', $draftOrder->customer_shopify_id)
            ->where('order_id', $draftOrder->order_id)
            ->where('created_at', '>=', $thirtyMinutesAgo)
            ->exists();

        if (! $exists) {
            ActivityLog::create([
                'performer' => 'admin',
                'verb' => 'delete',
                'message' => 'Admin Delete Order # '.$draftOrder->order_id,
                'customer_id' => $draftOrder->customer_shopify_id,
                'order_id' => $draftOrder->order_id,
            ]);
        }
    }
}
