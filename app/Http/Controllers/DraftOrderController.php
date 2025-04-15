<?php

namespace App\Http\Controllers;

use Exception;
use Carbon\Carbon;
use App\Models\Customer;
use App\Models\DraftOrder;
use App\Clients\Shopify\Client;
use App\Actions\DeleteDraftOrder;
use App\Actions\ManageDraftOrder;
use App\Exceptions\DraftOrderException;
use App\Http\Requests\DraftOrderRequest;
use App\Exceptions\StockAvailabilityException;

class DraftOrderController extends Controller
{
    public function __construct(
        private ManageDraftOrder $manageDraftOrder,
        private Client $shopifyClient,
    ) {}

    public function index(string $customerId)
    {
        $customerGid = 'gid://shopify/Customer/'.$customerId;
        $customerDraftOrder = DraftOrder::where('status', 'draft')->where('customer_shopify_id', $customerGid)->first();

        if (! $customerDraftOrder) {
            return response()->json([
                'error' => false,
                'error_message' => 'Draft order not found.',
                'data' => null,
            ]);
        }

        $customer = Customer::where('shopify_id', $customerGid)->first();
        if (! $customer) {
            return response()->json([
                'error' => true,
                'error_message' => 'Customer not found.',
                'data' => null,
            ]);
        }
        $customerLvl = $customer->level ?? null;
        if (! $customerLvl) {
            return response()->json([
                'error' => true,
                'error_message' => 'Customer level not found.',
                'data' => null,
            ]);
        }

        if (! $customer->hasLevelSetting()) {
            return response()->json([
                'error' => true,
                'error_message' => "Customer level settings not found for level: {$customerLvl}.",
                'data' => null,
            ]);
        }

        $levelHours = $customer->getCustomerLevelSetting();
        $draftOrder = $this->shopifyClient->getDraftOrder($customerDraftOrder->order_id);
        $orderCreatedAt = Carbon::parse($customerDraftOrder->created_at);
        $expiryTime = $orderCreatedAt->copy()->addHours($levelHours);

        return response()->json([
            'error' => false,
            'data' => [
                'draftOrder' => $draftOrder,
                'created_at' => $orderCreatedAt->toDateTimeString(),
                'expire_at' => $expiryTime->toDateTimeString(),
                'levelHours' => $levelHours,
            ],
        ]);
    }

    public function create(DraftOrderRequest $request)
    {
        try {
            $customer = $request->getCustomer();
            if (! $request->validCustomer()) {
                return response()->json([
                    'error' => true,
                    'message' => 'You cannot reserve items.',
                ]);
            }

            $existingDraftOrder = DraftOrder::where('status', 'draft')->where('customer_shopify_id', $request->getCustomerGid())->first();
            if ($existingDraftOrder) {
                $shopifyDraftOrder = $this->shopifyClient->getDraftOrder($existingDraftOrder->order_id);

                $message = 'Draft order updated successfully.';
            } else {
                $shopifyDraftOrder = null;
                $message = 'Draft order created successfully.';
            }
            $this->manageDraftOrder->execute($request->lineItems, $existingDraftOrder, $shopifyDraftOrder, $customer);

            return response()->json([
                'error' => false,
                'message' => $message,
            ]);
        } catch (DraftOrderException|StockAvailabilityException $e) {
            logger()->error($e->getMessage());
            if ($e instanceof StockAvailabilityException) {
                return response()->json($e->toResponse(), 400);
            }

            return response()->json([
                'status' => false,
                'error' => true,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    public function update(DraftOrderRequest $request, DeleteDraftOrder $deleteDraftOrder)
    {
        $validated = $request->validated();
        try {
            $customerId = $validated['customerId'];
            $lineItems = $validated['lineItems'] ?? [];
            if (empty($lineItems)) {
                $deleteDraftOrder->execute($customerId);

                return response()->json([
                    'error' => false,
                    'message' => 'Draft Order deleted successfully',
                ]);
            }

            $customer = $request->getCustomer();
            if (! $request->validCustomer()) {
                return response()->json([
                    'error' => true,
                    'message' => 'You cannot reserve items.',
                ]);
            }

            $existingDraftOrder = DraftOrder::where('status', 'draft')->where('customer_shopify_id', $request->getCustomerGid())->first();
            if ($existingDraftOrder) {
                $shopifyDraftOrder = $this->shopifyClient->getDraftOrder($existingDraftOrder->order_id);

                $message = 'Draft order updated successfully.';
            } else {
                $shopifyDraftOrder = null;
                $message = 'Draft order created successfully.';
            }
            $this->manageDraftOrder->execute($request->lineItems, $existingDraftOrder, $shopifyDraftOrder, $customer);

            return response()->json([
                'error' => false,
                'message' => $message,
            ]);

        } catch (Exception|StockAvailabilityException $e) {
            logger()->error($e->getMessage());
            if ($e instanceof StockAvailabilityException) {
                return response()->json($e->toResponse(), 400);
            }

            return response()->json([
                'status' => false,
                'error' => true,
                'message' => $e->getMessage(),
            ], 400);
        }
    }
}
