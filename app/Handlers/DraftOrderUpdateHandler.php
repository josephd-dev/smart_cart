<?php

namespace App\Handlers;

use Carbon\Carbon;
use App\Models\DraftOrder;
use App\Clients\Shopify\Client;
use App\Events\DraftOrderDeleted;
use App\Events\DraftOrderCompleted;
use App\Events\AdminUpdatedDraftOrder;
use App\Actions\CheckSmartCartTagFound;
use App\Actions\UpdateDraftOrderReserveTime;

class DraftOrderUpdateHandler
{
    public function __construct(
        private CheckSmartCartTagFound $checkSmartCartTagFound,
        private UpdateDraftOrderReserveTime $updateDraftOrderReserveTime,
        private Client $shopifyClient
    ) {}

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
            $shopifyDraft = $this->shopifyClient->getDraftOrder($orderId);
            $hasReservation = ! empty($shopifyDraft['reserveInventoryUntil'] ?? null);

            if (! $hasReservation) {
                $customerLevel = $this->extractCustomerLevel($order['customer']['tags'] ?? '');
                if ($customerLevel) {
                    $draftOrder->update(['tag' => $customerLevel]);
                    $this->updateDraftOrderReserveTime->execute($draftOrder);
                }
            }
        }
    }

    private function extractCustomerLevel(string $tags): ?string
    {
        $tagArray = array_map('trim', explode(',', $tags));
        $levels = ['lvl1', 'lvl2', 'lvl3', 'lvl4', 'lvl5'];

        foreach ($tagArray as $tag) {
            if (in_array($tag, $levels)) {
                return $tag;
            }
        }

        return null;
    }
}
