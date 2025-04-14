<?php

namespace App\Listeners;

use App\Models\ActivityLog;
use App\Events\AdminCreatedDraftOrder;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;

class LogAdminCreatedDraftOrder implements ShouldQueue
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function handle(AdminCreatedDraftOrder $event): void
    {
        $order = $event->shopifyOrder;
        $customer = $order['customer'];

        $message = 'Admin has create order # '.
            $order['admin_graphql_api_id'].' for customer '.
            $customer['first_name'].' '.$customer['last_name'].'. Reserved '.
            count($order['line_items']).' products';

        ActivityLog::create([
            'performer' => 'admin',
            'verb' => 'create',
            'message' => $message,
            'customer_id' => $customer['id'],
            'order_id' => $order['admin_graphql_api_id'],
        ]);
    }
}
