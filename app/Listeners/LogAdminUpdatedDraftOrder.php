<?php

namespace App\Listeners;

use App\Models\ActivityLog;
use App\Events\AdminUpdatedDraftOrder;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;

class LogAdminUpdatedDraftOrder implements ShouldQueue
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function handle(AdminUpdatedDraftOrder $event): void
    {
        $order = $event->order;
        $orderId = $order['admin_graphql_api_id'];
        $customerId = $order['customer']['id'];

        $productDetails = [];
        foreach ($order['line_items'] as $item) {
            $productDetails[] = $item['name'].' (Qty: '.$item['quantity'].')';
        }

        $message = 'Admin updated Order # '.$orderId.' with products:'.PHP_EOL.implode('<br/>', $productDetails);

        ActivityLog::create([
            'performer' => 'admin',
            'verb' => 'update',
            'message' => $message,
            'customer_id' => $customerId,
            'order_id' => $orderId,
        ]);
    }
}
