<?php

namespace App\Actions;

use App\Clients\Shopify\Client;
use App\Exceptions\DraftOrderException;
use App\Models\DraftOrder;

class FetchDraftOrder
{
    public function __construct(private Client $shopify) {}

    /**
     * @throws DraftOrderException
     */
    public function execute(string $customerId): ?DraftOrder
    {
        $customerDraftOrder = DraftOrder::where('customer_shopify_id', $customerId)
            ->where('status', 'draft')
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
