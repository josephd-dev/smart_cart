<?php

namespace App\Console\Commands;

use App\Clients\Shopify\Client;
use App\Mail\OrderExpireNotification;
use App\Models\DraftOrder;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class OrderExpireNotificationCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:order-expire-notification-command';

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

            $remainingTime = $now->diffInHours($expiryTime);

            if ($remainingTime <= 24) {
                if (! $order->is_expire_notification_sent) {
                    try {
                        $customerDetails = $shopify->getCustomerDetails($order->customer_shopify_id);
                    } catch (\Throwable $th) {
                        \logger()->error('Error in getting customer details', ['error' => $th->getMessage(), 'shopify_order_id' => $order->order_id]);

                        continue;
                    }
                    Mail::to($customerDetails['email'])
                        ->send(new OrderExpireNotification($expiryTime->toDateTimeString()));

                    $order->is_expire_notification_sent = true;
                    $order->save();
                }

            }
        }
    }
}
