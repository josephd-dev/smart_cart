<?php

namespace App\Handlers;

use App\Models\DraftOrder;

class DraftOrderUpdateHandler
{
    public function handle(string $shopName, array $order): void
    {
        if ($order['status'] == 'completed') {
            DraftOrder::where('order_id', $order['admin_graphql_api_id'])
                ->update([
                    'status' => 'completed',
                ]);
        }
    }
}
