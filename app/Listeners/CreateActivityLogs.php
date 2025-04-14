<?php

namespace App\Listeners;

use App\Models\ActivityLog;
use App\Events\DraftOrderCreated;
use App\Events\DraftOrderUpdated;
use Illuminate\Contracts\Queue\ShouldQueue;

class CreateActivityLogs implements ShouldQueue
{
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
        }
    }

    private function generateMessageForOrder(string $customerName, array $lineItems): string
    {
        $message = 'Customer '.$customerName.' has reserved the following products: ';
        $itemDetails = [];
        foreach ($lineItems as $lineItem) {
            $itemDetails[] = $lineItem['name'] === 'Default Title' ? $lineItem['product_name'] : $lineItem['name'].' (Qty: '.$lineItem['qty'].')';
            $itemDetails[] = 'Default Title';
        }

        $message .= implode('<br/> ', $itemDetails);

        return $message;
    }
}
