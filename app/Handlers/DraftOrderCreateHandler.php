<?php

namespace App\Handlers;

use App\Actions\CheckSmartCartTagFound;
use App\Actions\UpdateDraftOrderReserveTime;
use App\Models\ActivityLog;
use App\Models\DraftOrder;

class DraftOrderCreateHandler
{
    public function handle(string $shopName, array $order): void
    {
        $orderExists = DraftOrder::where('order_id', $order['admin_graphql_api_id'])
            ->exists();

        if ($orderExists) {
            return;
        }

        $checkSmartCartTagFound = app(CheckSmartCartTagFound::class);
        if (! $checkSmartCartTagFound->execute($order['tags'])) {
            return;
        }

        $tags = array_map('trim', explode(',', $order['customer']['tags']));

        $lvlFound = null;
        $levels = ['lvl1', 'lvl2', 'lvl3', 'lvl4', 'lvl5'];

        foreach ($tags as $tag) {
            if (in_array($tag, $levels)) {
                $lvlFound = $tag;
                break;
            }
        }

        $customer['lvlFound'] = $lvlFound;

        if ($customer['lvlFound'] != null) {
            $draftOrder = DraftOrder::create([
                'order_id' => $order['admin_graphql_api_id'],
                'customer_shopify_id' => $order['customer']['id'],
                'status' => 'draft',
                'tag' => $lvlFound,
            ]);

            $updateDraftOrderReserveTime = app(UpdateDraftOrderReserveTime::class);
            $updateDraftOrderReserveTime->execute($draftOrder);

            $message = 'Admin has create order # '.$order['admin_graphql_api_id'].' for customer  '.$order['customer']['first_name'].' '.$order['customer']['last_name'].'. Reserved '.count($order['line_items']).' products';

            $activity = ActivityLog::create([
                'performer' => 'admin',
                'verb' => 'create',
                'message' => $message,
                'customer_id' => $order['customer']['id'],
                'order_id' => $order['admin_graphql_api_id'],
            ]);
            info($activity);

            return;
        }

        $activity = ActivityLog::create([
            'performer' => 'admin',
            'verb' => 'not create',
            'message' => 'Order '.$order['admin_graphql_api_id'].' not create in app customer lvl not found',
            'customer_id' => $order['customer']['id'],
            'order_id' => $order['admin_graphql_api_id'],
        ]);
    }
}
