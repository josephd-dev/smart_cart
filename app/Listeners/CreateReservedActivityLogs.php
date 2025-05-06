<?php

namespace App\Listeners;

use App\Models\ActivityLog;
use App\Events\DraftOrderCreated;
use App\Events\DraftOrderUpdated;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;

class CreateReservedActivityLogs implements ShouldQueue
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Handle the event.
     */
    public function handle(DraftOrderCreated|DraftOrderUpdated $event): void
    {
        $customerName = $event->draftOrder->customer->shopify_name;
        $lineItems = $event->lineItems ?? [];
        $message = $this->generateMessageForOrder($customerName, $lineItems);
        if ($event instanceof DraftOrderCreated) {
            ActivityLog::create([
                'performer' => 'customer',
                'verb' => 'created',
                'customer_id' => $event->draftOrder->customer_shopify_id,
                'order_id' => $event->draftOrder->order_id,
                'message' => $message,
            ]);
        } else {
            ActivityLog::create([
                'performer' => 'customer',
                'verb' => 'updated',
                'customer_id' => $event->draftOrder->customer_shopify_id,
                'order_id' => $event->draftOrder->order_id,
                'message' => $message,
            ]);
        }
    }

    private function generateMessageForOrder(string $customerName, array $lineItems): string
    {
        $message = 'Customer '.$customerName.' has reserved the following products: ';
        $itemDetails = [];
        foreach ($lineItems as $lineItem) {
            $name = $lineItem['name'] === 'Default Title' ? $lineItem['product_name'] : $lineItem['name'];
            $qty = ($lineItem && isset($lineItem['qty'])) ? $lineItem['qty'] : $lineItem['quantity'];
            $itemDetails[] = "$name (Qty: $qty)";

        }

        $message .= implode('<br/> ', $itemDetails);

        return $message;
    }
}
