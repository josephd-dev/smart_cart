<?php

namespace App\Handlers;

use App\Actions\CheckSmartCartTagFound;
use App\Actions\UpdateDraftOrderReserveTime;
use App\Clients\Shopify\Client;
use App\Models\ActivityLog;
use App\Models\DraftOrder;
use Carbon\Carbon;

class DraftOrderUpdateHandler
{
    public function handle(string $shopName, array $order): void
    {
        \info('order to DraftOrderUpdateHandler', ['order' => $order]);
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
                ActivityLog::create([
                    'performer' => 'admin',
                    'verb' => 'update',
                    'message' => 'Admin Update Order # ' . $order['admin_graphql_api_id'],
                    'customer_id' => $order['customer']['id'],
                    'order_id' => $order['admin_graphql_api_id'],
                ]);

                $orderExists = DraftOrder::where('order_id', $order['admin_graphql_api_id'])->exists();
                if ($orderExists) {
                    $shopifyClient = app(Client::class);
                    $draftOrderDetails = $shopifyClient->getDraftOrder($order['admin_graphql_api_id']);
                    $haveReservationTime = isset($draftOrderDetails['reserveInventoryUntil']) && ! empty($draftOrderDetails['reserveInventoryUntil']);
                }
                \info('order exists and have reservation time', ['orderExists' => $orderExists, 'haveReservationTime' => $haveReservationTime]);

                if ($orderExists && !$haveReservationTime) {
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
                    \info(
                        'Not creating DraftOrder because no level tag found on customer ' . $order['customer']['id'],
                        [
                            'customer' => $order['customer'],
                            'lvlFound' => $lvlFound,
                            'tags' => $tags,
                            'levels' => $levels,
                        ]
                    );

                    if ($customer['lvlFound'] != null) {
                        $draftOrder = DraftOrder::create([
                            'order_id' => $order['admin_graphql_api_id'],
                            'customer_shopify_id' => $order['customer']['id'],
                            'status' => 'draft',
                            'tag' => $lvlFound,
                        ]);

                        $updateDraftOrderReserveTime = app(UpdateDraftOrderReserveTime::class);
                        $updateDraftOrderReserveTime->execute($draftOrder);

                        \info('Draft order create by update', ['draft' => $draftOrder]);
                    }
                }
            }
        }
    }
}
