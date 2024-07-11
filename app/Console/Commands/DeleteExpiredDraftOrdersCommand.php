<?php

namespace App\Console\Commands;

use App\Clients\Shopify\Client;
use App\Models\ActivityLog;
use App\Models\DraftOrder;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Console\Command;

class DeleteExpiredDraftOrdersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:delete-expired-draft-orders-command';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle(Client $shopify): void
    {

        $now = Carbon::now();
        $settings = Setting::first();
        $orders = DraftOrder::where('status', 'draft')->get();

        foreach ($orders as $order) {
            $orderTag = $order->tag;
            $levelHours = $settings->$orderTag;
            $orderCreatedAt = Carbon::parse($order->created_at);
            $expiryTime = $orderCreatedAt->copy()->addHours($levelHours);
            info($orderTag);
            info($levelHours);
            info($order);
            info($now);
            info($orderCreatedAt);
            info($expiryTime);
            if ($expiryTime->lessThan($now)) {
                $shopify->deleteDraftOrder($order->order_id);
                $order->delete();

                ActivityLog::create([
                    'performer' => 'app',
                    'verb' => 'delete',
                    'message' => 'Order # '.$order->order_id.' has been deleted due to expiration',
                    'customer_id' => $order->customer_shopify_id,
                    'order_id' => $order->order_id,
                ]);
            }
        }
    }
}
