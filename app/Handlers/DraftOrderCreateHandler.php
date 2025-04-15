<?php

namespace App\Handlers;

use App\Models\DraftOrder;
use App\Events\AdminCreatedDraftOrder;
use App\Actions\CheckSmartCartTagFound;
use App\Actions\UpdateDraftOrderReserveTime;

class DraftOrderCreateHandler
{
    public function __construct(private CheckSmartCartTagFound $checkSmartCartTagFound, private UpdateDraftOrderReserveTime $updateDraftOrderReserveTime) {}

    public function handle(string $shopName, array $order): void
    {
        $orderExists = DraftOrder::where('order_id', $order['admin_graphql_api_id'])
            ->exists();

        if ($orderExists) {
            return;
        }
        if (! $this->checkSmartCartTagFound->execute($order['tags'])) {
            return;
        }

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

            $this->updateDraftOrderReserveTime->execute($draftOrder);

            event(new AdminCreatedDraftOrder($draftOrder, $order));

            return;
        }
    }
}
