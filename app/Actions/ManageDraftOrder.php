<?php

namespace App\Actions;

use Exception;
use App\Models\Customer;
use App\Models\DraftOrder;

class ManageDraftOrder
{
    public function __construct(
        private ValidateDraftOrderInventory $validateInventory,
        private UpdateDraftOrder $updateDraftOrder,
        private CreateDraftOrder $createDraftOrder,
    ) {}

    /**
     * Create or update a draft order based on customer and line item status.
     */
    public function execute(array $lineItems, ?DraftOrder $localDraftOrder, ?array $shopifyDraftOrder, Customer $customer): void
    {
        $inventoryCheck = $this->validateInventory->execute($lineItems, $shopifyDraftOrder);
        $inventories = $inventoryCheck['inventories'];

        if ($shopifyDraftOrder) {
            \info('Shopify draft order exist for customer: '.$customer->shopify_id);
            try {
                $this->updateDraftOrder->execute($lineItems, $shopifyDraftOrder, $localDraftOrder, $inventories);

                return;
            } catch (\Throwable $e) {
                throw new Exception('Failed to update draft order. '.$e->getMessage());
            }
        }

        try {
            $this->createDraftOrder->execute($lineItems, $customer, $inventories);

            return;
        } catch (\Throwable $e) {
            throw new Exception('Failed to create draft order. '.$e->getMessage());
        }
    }
}
