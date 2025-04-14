<?php

namespace App\Listeners;

use App\Models\ActivityLog;
use App\Events\DraftOrderDeleted;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;

class LogDraftOrderDeleted implements ShouldQueue
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Handle the event.
     *
     * @return void
     */
    public function handle(DraftOrderDeleted $event)
    {
        $order = $event->shopifyOrder;
        ActivityLog::create([
            'performer' => 'app',
            'verb' => 'delete',
            'message' => 'App delete order '.$order['admin_graphql_api_id'].' from app as reserve_cart tag not found',
            'customer_id' => $order['customer']['id'],
            'order_id' => $order['admin_graphql_api_id'],
        ]);
    }
}
