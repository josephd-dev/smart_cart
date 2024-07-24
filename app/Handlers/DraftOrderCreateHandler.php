<?php

namespace App\Handlers;

use App\Models\ActivityLog;
use App\Models\DraftOrder;

class DraftOrderCreateHandler
{
    public function handle(string $shopName, array $order): void
    {
        info($order);

        $orderExists = DraftOrder::where('order_id', $order['admin_graphql_api_id'])
            ->exists();

        if ($orderExists) {
            return;
        }

        $tags = array_map('trim', explode(',', $order['tags']));
        info($tags);
        $smartTagFound = false;

        foreach ($tags as $tag) {
            if ($tag == 'smart_cart') {
                $smartTagFound = true;
                break;
            }
        }

        if (! $smartTagFound) {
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
            DraftOrder::create([
                'order_id' => $order['admin_graphql_api_id'],
                'customer_shopify_id' => $order['customer']['id'],
                'status' => 'draft',
                'tag' => $lvlFound,
            ]);

            $message = 'Admin has create order # '.$order['admin_graphql_api_id'].' for customer  '.$order['customer']['first_name'].' '.$order['customer']['last_name'].'. Reserved '.count($order['line_items']).' products';

            $activity = ActivityLog::create([
                'performer' => 'admin',
                'verb' => 'create',
                'message' => $message,
                'customer_id' => $order['customer']['id'],
                'order_id' => $order['admin_graphql_api_id'],
            ]);

            info($activity);
        }
    }
}
