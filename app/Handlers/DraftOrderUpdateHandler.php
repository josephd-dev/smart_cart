<?php

namespace App\Handlers;

use App\Models\ActivityLog;
use App\Models\DraftOrder;
use Carbon\Carbon;

class DraftOrderUpdateHandler
{
    public function handle(string $shopName, array $order): void
    {
        $draftOrder = DraftOrder::where('order_id', $order['admin_graphql_api_id'])->first();

        if (! $draftOrder) {
            \logger()->info('Order not found when update draft order id ', ['order_id' => $order['id']]);

            return;
        }

        if ($order['status'] == 'completed') {
            DraftOrder::where('order_id', $order['admin_graphql_api_id'])
                ->update([
                    'status' => 'completed',
                ]);

            ActivityLog::create([
                'performer' => 'customer',
                'verb' => 'order completed',
                'message' => 'Customer Completed Order # '.$order['admin_graphql_api_id'],
                'customer_id' => $order['customer']['id'],
                'order_id' => $order['admin_graphql_api_id'],
            ]);

        } else {
            $thirtyMinutesAgo = Carbon::now()->subMinutes(30);

            $exists = ActivityLog::where('performer', 'customer')
                ->where('verb', 'update')
                ->where('customer_id', $order['customer']['id'])
                ->where('order_id', $order['admin_graphql_api_id'])
                ->where('created_at', '>=', $thirtyMinutesAgo)
                ->exists();

            if (! $exists) {
                ActivityLog::create([
                    'performer' => 'admin',
                    'verb' => 'update',
                    'message' => 'Admin Update Order # '.$order['admin_graphql_api_id'],
                    'customer_id' => $order['customer']['id'],
                    'order_id' => $order['admin_graphql_api_id'],
                ]);
            }
        }
    }
}
