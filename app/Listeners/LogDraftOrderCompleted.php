<?php

namespace App\Listeners;

use App\Models\ActivityLog;
use App\Events\DraftOrderCompleted;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;

class LogDraftOrderCompleted implements ShouldQueue
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function handle(DraftOrderCompleted $event): void
    {
        $draftOrder = $event->draftOrder;

        ActivityLog::create([
            'performer' => 'customer',
            'verb' => 'order completed',
            'message' => 'Customer completed Order # '.$draftOrder->order_id,
            'customer_id' => $draftOrder->customer_shopify_id,
            'order_id' => $draftOrder->order_id,
        ]);
    }
}
