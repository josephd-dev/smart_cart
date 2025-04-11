<?php

namespace App\Actions;

use App\Models\Customer;
use App\Models\DraftOrder;
use App\Events\DraftOrderCreated;
use App\Events\DraftOrderUpdated;
use App\Exceptions\DraftOrderException;

class ManageDraftOrder
{
    public function __construct(
        private ValidateDraftOrderInventory $validateInventory,
        private MergeDraftOrderLineItems $mergeLineItems,
        private UpdateDraftOrder $updateDraftOrder,
        private CreateDraftOrder $createDraftOrder,
        private DeleteOrderIfNoLineItemFound $deleteOrderIfNoLineItemFound,
    ) {}

    /**
     * Create or update a draft order based on customer and line item status.
     */
    public function execute(array $lineItems, ?DraftOrder $localDraftOrder, ?array $shopifyDraftOrder, Customer $customer): array
    {
        $inventoryCheck = $this->validateInventory->execute($lineItems, $shopifyDraftOrder);

        if (! $inventoryCheck['status']) {
            return [
                'lowStock' => true,
                'error' => true,
                'message' => $inventoryCheck['message'],
            ];
        }

        if ($shopifyDraftOrder) {
            try {
                $mergedItems = $this->mergeLineItems->execute($shopifyDraftOrder['lineItems']['edges'], $lineItems);
                if (empty($mergedItems)) {
                    $this->deleteOrderIfNoLineItemFound->execute($customer->shopify_id);

                    return [
                        'error' => false,
                        'message' => 'Draft Order deleted successfully',
                    ];
                }
                $this->updateDraftOrder->execute($mergedItems, $shopifyDraftOrder, $localDraftOrder, $inventoryCheck['inventories']);
                event(new DraftOrderUpdated($localDraftOrder, $lineItems));

                return [
                    'error' => false,
                    'message' => 'Draft Order updated successfully',
                ];
            } catch (\Throwable $e) {
                throw new DraftOrderException('Failed to update draft order. '.$e->getMessage());
            }
        }

        try {
            $newDraftOrder = $this->createDraftOrder->execute($lineItems, $customer, $inventoryCheck['inventories']);
            event(new DraftOrderCreated($newDraftOrder, $lineItems));

            return [
                'error' => false,
                'message' => 'Draft Order created successfully',
            ];
        } catch (\Throwable $e) {
            throw new DraftOrderException('Failed to create draft order. '.$e->getMessage());
        }
    }
}
