<?php

namespace App\Handlers;

use Carbon\Carbon;
use App\Models\Customer;
use App\Models\DraftOrder;
use App\Clients\Shopify\Client;
use App\Events\DraftOrderDeleted;
use App\Events\DraftOrderCompleted;
use App\Events\AdminUpdatedDraftOrder;
use App\Actions\CheckSmartCartTagFound;
use App\Actions\UpdateDraftOrderReserveTime;

class DraftOrderUpdateHandler
{
    public function __construct(private CheckSmartCartTagFound $checkSmartCartTagFound, private Client $shopifyClient) {}

    public function handle(string $shopName, array $order): void
    {
        $orderId = $order['admin_graphql_api_id'] ?? null;
        $customerId = $order['customer']['id'] ?? null;

        if (! $orderId || ! $customerId) {
            \logger()->warning('Missing order ID or customer ID on incoming draft order update.', compact('orderId', 'customerId'));

            return;
        }

        if (! $this->checkSmartCartTagFound->execute($order['tags'])) {
            $draftOrder = DraftOrder::where('order_id', $orderId)->first();
            if (! $draftOrder) {
                \logger()->info('Draft order not found during deletion process.', ['order_id' => $orderId]);

                return;
            }

            $draftOrder->delete();
            event(new DraftOrderDeleted($order));

            return;
        }

        $draftOrder = DraftOrder::where('order_id', $orderId)->first();
        if ($order['status'] === 'completed') {
            if ($draftOrder) {
                $draftOrder->update(['status' => 'completed']);
                event(new DraftOrderCompleted($draftOrder));
            }

            return;
        }

        // Log admin update only once within 30 mins
        $recentlyUpdated = \App\Models\ActivityLog::where([
            ['performer', '=', 'customer'],
            ['verb', '=', 'update'],
            ['customer_id', '=', $customerId],
            ['order_id', '=', $orderId],
            ['created_at', '>=', Carbon::now()->subMinutes(30)],
        ])->exists();

        if (! $recentlyUpdated) {
            event(new AdminUpdatedDraftOrder($order));
        }

        // Ensure reservation is set if it's missing
        if ($draftOrder) {
            \info('The draft order is', [$draftOrder]);
            $customer = Customer::where('shopify_id', $draftOrder->customer_shopify_id)->first();
            \info('The customer is', [$customer]);
            $shopifyDraftOrder = $this->shopifyClient->getDraftOrder($orderId);

            $expirationDate = $shopifyDraftOrder['reserveInventoryUntil'] ? Carbon::parse($shopifyDraftOrder['reserveInventoryUntil']) : null;
            $now = Carbon::now();

            if ($expirationDate === null || $expirationDate < $now) {
                return;
            }
            $tag = (int) $customer->getCustomerLevelSetting();
            $draftOrder->update(['tag' => $tag]);
            // $this->updateDraftOrderReserveTime->execute($draftOrder, $shopifyDraftOrder);
        }
    }
}
