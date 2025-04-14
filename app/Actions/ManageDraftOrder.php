<?php

namespace App\Actions;

use App\Models\Customer;
use App\Models\DraftOrder;
use App\Exceptions\DraftOrderException;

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
    public function execute(array $lineItems, ?DraftOrder $localDraftOrder, ?array $shopifyDraftOrder, Customer $customer): array
    {
        $inventoryCheck = $this->validateInventory->execute($lineItems, $shopifyDraftOrder);
        $inventories = $inventoryCheck['inventories'];

        if ($shopifyDraftOrder) {
            try {
                $this->updateDraftOrder->execute($lineItems, $shopifyDraftOrder, $localDraftOrder, $inventories);

                return [
                    'error' => false,
                    'message' => 'Draft Order updated successfully',
                ];
            } catch (\Throwable $e) {
                throw new DraftOrderException('Failed to update draft order. '.$e->getMessage());
            }
        }

        try {
            $newDraftOrder = $this->createDraftOrder->execute($lineItems, $customer, $inventories);

            return [
                'error' => false,
                'message' => 'Draft Order created successfully',
            ];
        } catch (\Throwable $e) {
            throw new DraftOrderException('Failed to create draft order. '.$e->getMessage());
        }
    }
}
