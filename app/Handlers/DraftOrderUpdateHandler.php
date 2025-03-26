<?php

namespace App\Handlers;

use Carbon\Carbon;
use App\Models\DraftOrder;
use App\Models\ActivityLog;
use App\Clients\Shopify\Client;
use App\Actions\CheckSmartCartTagFound;
use App\Actions\UpdateDraftOrderReserveTime;

class DraftOrderUpdateHandler
{
    public function handle(string $shopName, array $order): void
    {
        $checkSmartCartTagFound = app(CheckSmartCartTagFound::class);
        if (! $checkSmartCartTagFound->execute($order['tags'])) {
            $draftOrder = DraftOrder::where('order_id', $order['admin_graphql_api_id'])->first();
            if (! $draftOrder) {
                \logger()->info('Order not found when update draft order id ', ['order_id' => $order['id']]);

                return;
            }

            $draftOrder->delete();

            ActivityLog::create([
                'performer' => 'app',
                'verb' => 'delete',
                'message' => 'App delete order ' . $order['admin_graphql_api_id'] . ' from app as reserve_cart tag not found',
                'customer_id' => $order['customer']['id'],
                'order_id' => $order['admin_graphql_api_id'],
            ]);

            return;
        }
        $draftOrder = DraftOrder::where('order_id', $order['admin_graphql_api_id'])->first();
        if (! isset($order['customer']) || ! isset($order['customer']['id'])) {
            info('No customer found on DraftOrder ' . $order['admin_graphql_api_id']);
        }
        if ($order['status'] == 'completed') {
            DraftOrder::where('order_id', $order['admin_graphql_api_id'])
                ->update([
                    'status' => 'completed',
                ]);

            ActivityLog::create([
                'performer' => 'customer',
                'verb' => 'order completed',
                'message' => 'Customer Completed Order # ' . $order['admin_graphql_api_id'],
                'customer_id' => $order['customer']['id'],
                'order_id' => $order['admin_graphql_api_id'],
            ]);
        } else {
            $thirtyMinutesAgo = Carbon::now()->subMinutes(30);

            $exists = ActivityLog::where('performer', 'customer')
                ->where('verb', 'update')
                ->where('customer_id', $order['customer']['id'])
                ->where('order_id', $order['admin_graphql_api_id'])
                ->where('created_at', '>=', $thirtyMinutesAgo)
                ->exists();

            if (! $exists) {
                $productDetails = [];
                foreach ($order['line_items'] as $item) {
                    $productDetails[] = $item['name'] . ' (Qty: ' . $item['quantity'] . ')';
                }

                $message = 'Admin Update Order # ' . $order['admin_graphql_api_id'] . ' with products:' . PHP_EOL . '  ';
                $message .= implode('<br/> ', $productDetails);

                ActivityLog::create([
                    'performer' => 'admin',
                    'verb' => 'update',
                    'message' => $message,
                    'customer_id' => $order['customer']['id'],
                    'order_id' => $order['admin_graphql_api_id'],
                ]);

                $orderExists = DraftOrder::where('order_id', $order['admin_graphql_api_id'])->exists();
                if ($orderExists) {
                    $shopifyClient = app(Client::class);
                    $draftOrderDetails = $shopifyClient->getDraftOrder($order['admin_graphql_api_id']);
                    $haveReservationTime = isset($draftOrderDetails['reserveInventoryUntil']) && ! empty($draftOrderDetails['reserveInventoryUntil']);
                }

                if (!$orderExists || ($orderExists && !$haveReservationTime)) {
                    $tags = array_map('trim', explode(',', $order['customer']['tags']));

                    $lvlFound = null;
                    $levels = ['lvl1', 'lvl2', 'lvl3', 'lvl4', 'lvl5'];
                    foreach ($tags as $tag) {
                        if (in_array($tag, $levels)) {
                            $lvlFound = $tag;
                            break;
                        }
                    }

                    $customer['lvlFound'] = $lvlFound;

                    if ($customer['lvlFound'] != null) {
                        $draftOrder = DraftOrder::create([
                            'order_id' => $order['admin_graphql_api_id'],
                            'customer_shopify_id' => $order['customer']['id'],
                            'status' => 'draft',
                            'tag' => $lvlFound,
                        ]);

                        // $updateDraftOrderReserveTime = app(UpdateDraftOrderReserveTime::class);
                        // $updateDraftOrderReserveTime->execute($draftOrder);

                        \info('Draft order create by update', ['draft' => $draftOrder]);
                    } else {
                        \info('Not creating DraftOrder because no level tag found on customer ' . $order['customer']['id']);
                    }
                }
            }
        }
    }
}
