<?php

namespace App\Handlers;

use App\Models\DraftOrder;

class DraftOrderDelete
{
    public function handle(string $shopName, array $order): void
    {
        info($order);
        $orderId = 'gid://shopify/DraftOrder/'.$order['id'];

        DraftOrder::where('order_id', $orderId)
            ->delete();
    }
}
