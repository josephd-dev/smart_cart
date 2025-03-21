<?php

namespace App\Actions;

use App\Models\DraftOrder;
use App\Clients\Shopify\Client;
use App\Exceptions\DraftOrderException;

class FetchDraftOrder
{
    public function __construct(private Client $shopify) {}

    /**
     * @throws DraftOrderException
     */
    public function execute(string $customerId): ?DraftOrder
    {
        $gid = "gid://shopify/Customer/{$customerId}";
        $customerDraftOrder = DraftOrder::where('status', 'draft')
            ->where(function ($query) use ($customerId, $gid) {
                $query->where('customer_shopify_id', $customerId)
                    ->orWhere('customer_shopify_id', $gid);
            })
            ->first();

        if ($customerDraftOrder) {
            $draftOrder = $this->shopify->getDraftOrder($customerDraftOrder->order_id);

            if (! $draftOrder) {
                throw new DraftOrderException("Draft order not found for customer ID {$customerId}");
            }

            return $customerDraftOrder;
        }

        return null;
    }
}
