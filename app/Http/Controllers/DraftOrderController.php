<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Setting;
use App\Models\DraftOrder;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use App\Clients\Shopify\Client;
use App\Actions\FetchDraftOrder;
use App\Actions\GetCustomerInfo;
use App\Models\FacebookCustomer;
use App\Actions\CreateDraftOrder;
use App\Actions\UpdateDraftOrder;
use App\Exceptions\DraftOrderException;
use App\Actions\DeleteOrderIfNoLineItemFound;
use App\Actions\GenerateMessageForUpdateOrder;
use App\Exceptions\StockAvailabilityException;

class DraftOrderController extends Controller
{
    public function __construct(
        private CreateDraftOrder $createDraftOrder,
        private UpdateDraftOrder $updateDraftOrder,
        private FetchDraftOrder $fetchDraftOrder,
        private GetCustomerInfo $getCustomerInfo,
        private GenerateMessageForUpdateOrder $generateMessageForUpdateOrder
    ) {}

    public function index(string $customerId, Client $shopify, GetCustomerInfo $getCustomerInfo)
    {
        $customerGid = 'gid://shopify/Customer/'.$customerId;
        $customerDraftOrder = DraftOrder::where('status', 'draft')
            ->where(function ($query) use ($customerId, $customerGid) {
                $query->where('customer_shopify_id', $customerId)
                    ->orWhere('customer_shopify_id', $customerGid);
            })
            ->first();

        if (! $customerDraftOrder) {
            return response()->json([
                'error' => false,
                'error_message' => 'Draft order not found.',
                'data' => null,
            ]);
        }

        $customer = $getCustomerInfo->execute($customerId);
        $customerLvl = $customer['lvlFound'] ?? null;

        if (! $customerLvl) {
            return response()->json([
                'error' => true,
                'error_message' => 'Customer level not found.',
                'data' => null,
            ]);
        }

        $setting = Setting::first();

        if (! isset($setting->$customerLvl)) {
            return response()->json([
                'error' => true,
                'error_message' => "Customer level settings not found for level: {$customerLvl}.",
                'data' => null,
            ]);
        }

        $levelHours = $setting->$customerLvl;
        $draftOrder = $shopify->getDraftOrder($customerDraftOrder->order_id);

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

    public function create(Request $request, Client $shopify)
    {
        $request->validate([
            'customerId' => ['required'],
            'lineItems' => ['required', 'array'],
            'lineItems.*.variantId' => ['required'],
            'lineItems.*.name' => ['required', 'string'],
            'lineItems.*.product_name' => ['nullable', 'string'],
            'lineItems.*.qty' => ['required', 'numeric'],
        ]);

        try {
            $result = $this->createOrUpdateDraftOrder($request->lineItems, $request->customerId, $shopify);

            return response()->json([
                'error' => $result['error'],
                'message' => $result['message'],
            ]);
        } catch (DraftOrderException $e) {
            logger()->error($e->getMessage());

            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
            ], 400);
        } catch (StockAvailabilityException $e) {
            logger()->error($e->getMessage());

            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    public function reservedProductFromFacebook(FacebookCustomer $facebookCustomer, Request $request, Client $shopify)
    {
        $request->validate([
            'product_id' => ['required', 'int'],
        ]);
        $productGid = 'gid://shopify/Product/'.$request->product_id;
        $productDetails = $shopify->getProduct($productGid);
        $lineItem = [[
            'variantId' => $productDetails['variants']['nodes'][0]['id'],
            'qty' => 1,
            'name' => $productDetails['variants']['nodes'][0]['title'],
            'product_name' => $productDetails['title'],
        ]];
        $newDraftOrder = true;
        $customerDraftOrder = DraftOrder::where('customer_shopify_id', $facebookCustomer->shopify_id)->orWhere('customer_shopify_id', 'gid://shopify/Customer/'.$facebookCustomer->shopify_id)->where('status', 'draft')->first();
        if ($customerDraftOrder) {
            $newDraftOrder = false;
        }
        $result = $this->createOrUpdateDraftOrder($lineItem, (string) $facebookCustomer->shopify_id, $shopify);

        if (isset($result['lowStock'])) {
            return response()->json([
                'error' => $result['error'],
                'message' => 'We could not reserve this product because it is out of stock',
            ]);
        }

        $message = 'The product has been reserved.';
        if ($newDraftOrder) {
            $message .= 'And your invoice has been started.';
        }
        \info('returning message', [$message]);

        return response()->json([
            'error' => $result['error'],
            'message' => $message,
            'image_url' => $productDetails['featuredImage']['url'],
            'is_wait_list' => false,
        ]);
    }

    private function createOrUpdateDraftOrder(array $lineItems, string $customerId, Client $shopify)
    {
        $result = $this->checkStockAvailabilitiesOfVariants($lineItems, $customerId, $shopify, false);
        if (! $result['status']) {
            return [
                'error' => true,
                'message' => $result['message'],
                'lowStock' => true,
            ];
        }
        $customer = $this->getCustomerInfo->execute($customerId);
        if ($customer['lvlFound'] === null) {
            throw new DraftOrderException('You cannot reserve items');
        }

        $existingDraftOrder = $this->fetchDraftOrder->execute($customerId);
        if ($existingDraftOrder) {
            $lineItems = $this->getAndMergePreviousDraftOrderLineItems($lineItems, $existingDraftOrder->order_id, $shopify);
            $this->updateDraftOrder->execute($lineItems, $customer, $existingDraftOrder, $result['inventories']);
            $message = $this->generateMessageForOrderCreate($customer['name'], $lineItems);
            ActivityLog::create([
                'performer' => 'customer',
                'verb' => 'update',
                'message' => $message,
                'customer_id' => $customerId,
                'order_id' => $existingDraftOrder->order_id,
            ]);

            return [
                'error' => false,
                'message' => 'Draft Order updated successfully',
            ];
        }
        $draftOrder = $this->createDraftOrder->execute($lineItems, $customer, $result['inventories']);
        $message = $this->generateMessageForOrderCreate($customer['name'], $lineItems);
        ActivityLog::create([
            'performer' => 'customer',
            'verb' => 'add',
            'customer_id' => $customer['id'],
            'message' => $message,
            'order_id' => $draftOrder->order_id,
        ]);

        return [
            'error' => false,
            'message' => 'Draft Order created successfully',
        ];
    }

    //FIXME: This function needs to be refactored. Will do it in next PR
    private function checkStockAvailabilitiesOfVariants(array $lineItems, string $customerId, Client $shopify, bool $calcQtyDifference)
    {
        $gid = "gid://shopify/Customer/{$customerId}";
        $customerDraftOrder = DraftOrder::where('status', 'draft')
            ->where(function ($query) use ($customerId, $gid) {
                $query->where('customer_shopify_id', $customerId)
                    ->orWhere('customer_shopify_id', $gid);
            })
            ->first();
        $draftOrder = null;
        if ($customerDraftOrder) {
            $draftOrder = $shopify->getDraftOrder($customerDraftOrder->order_id);
        }
        $inventoryQuantities = [];

        foreach ($lineItems as &$lineItem) {
            if ($draftOrder !== null) {
                foreach ($draftOrder['lineItems']['edges'] as $orderLineItem) {
                    if ($lineItem['variantId'] == $orderLineItem['node']['variant']['id']) {
                        $currentQuantity = $orderLineItem['node']['quantity'];
                        $availableQuantity = $orderLineItem['node']['variant']['inventoryQuantity'];
                        $newQuantity = $lineItem['qty'];

                        $lineItem['currentQuantity'] = $currentQuantity;
                        if ($newQuantity > $currentQuantity && $availableQuantity <= 0) {
                            $productTitle = $orderLineItem['node']['title'];

                            $activityMessage = "Customer wants to add product '{$productTitle}' quantity {$newQuantity}, but only {$availableQuantity} is available.";

                            ActivityLog::create([
                                'performer' => 'customer',
                                'verb' => 'add',
                                'customer_id' => $customerId,
                                'message' => $activityMessage,
                                'order_id' => $draftOrder['id'] ?? null,
                            ]);

                            return response()->json([
                                'error' => true,
                                'message' => "Product '{$productTitle}' is out of stock",
                            ]);
                        }
                    }
                }
            }

            $variant_id = preg_replace('/\D/', '', $lineItem['variantId']);
            $shopifyVariant = $shopify->getProductVariant($variant_id);
            $availableQuantity = $shopifyVariant['inventory_quantity'];

            if ($availableQuantity <= 0) {
                return [
                    'status' => false,
                    'error' => true,
                    'message' => 'Product is out of stock',
                ];
            }
            $inventoryQuantities[] = [
                'variant_id' => $lineItem['variantId'],
                'inventory_quantity' => $availableQuantity,
            ];
        }
        unset($lineItem);

        return ['status' => true, 'inventories' => $inventoryQuantities];
    }

    private function generateMessageForOrderCreate(string $customerName, array $lineItems): string
    {
        $message = 'Customer '.$customerName.' has reserved the following products: ';
        $itemDetails = [];
        foreach ($lineItems as $lineItem) {
            $lineItem['product_name'] = $lineItem['product_name'] ?? 'Product Name';
            // $itemDetails[] = $lineItem['name'] === 'Default Title' ? $lineItem['product_name'] : $lineItem['name'].' (Qty: '.$lineItem['qty'].')';
            $itemDetails[] = 'Default Title';
        }

        $message .= implode('<br/> ', $itemDetails);

        return $message;
    }

    public function update(Request $request, Client $shopify, DeleteOrderIfNoLineItemFound $deleteOrderIfNoLineItemFound, GetCustomerInfo $getCustomerInfo)
    {
        $validated = $request->validate([
            'customerId' => ['required'],
            'lineItems' => ['nullable', 'array'],
            'lineItems.*.variantId' => ['nullable'],
            'lineItems.*.qty' => ['nullable', 'numeric'],
            'lineItems.*.name' => ['required', 'string'],
            'lineItems.*.product_name' => ['nullable', 'string'],
        ]);
        $customerId = $validated['customerId'];
        $lineItems = $validated['lineItems'];
        if (empty($request->lineItems)) {
            $deleteOrderIfNoLineItemFound->execute($customerId);

            return response()->json([
                'error' => false,
                'message' => 'Draft Order deleted successfully',
            ]);
        }

        $customer = $getCustomerInfo->execute($customerId);
        if ($customer['lvlFound'] == null) {
            return response()->json([
                'error' => true,
                'message' => 'You cannot reserve items',
            ]);
        }

        $customerDraftOrder = DraftOrder::where(function ($query) use ($customerId) {
            $query->where('customer_shopify_id', $customerId)->orWhere('customer_shopify_id', 'gid://shopify/Customer/'.$customerId);
        })->where('status', 'draft')->first();
        foreach ($lineItems as $index => $lineItem) {
            if (isset($lineItem['applied_discount']) && $lineItem['applied_discount'] != null) {
                unset($lineItem['applied_discount']['amountSet']);

                $appliedDiscount = [
                    'description' => '',
                    'value' => (float) $lineItem['applied_discount']['value'],
                    'valueType' => strtoupper($lineItem['applied_discount']['valueType']),
                    'title' => $lineItem['applied_discount']['title'],
                ];
                $lineItems[$index]['applied_discount'] = $appliedDiscount;
            }
        }
        $result = $this->checkStockAvailabilitiesOfVariants($lineItems, $customerId, $shopify, false);
        if (! $customerDraftOrder) {
            $this->createDraftOrder->execute($lineItems, $customer, $result['inventories']);

            return response()->json([
                'error' => false,
                'message' => 'Draft Order created successfully',
            ]);
        } else {
            $draftOrder = $shopify->getDraftOrder($customerDraftOrder->order_id);
            foreach ($lineItems as &$lineItem) {
                foreach ($draftOrder['lineItems']['edges'] as $orderLineItem) {
                    if ($lineItem['variantId'] == $orderLineItem['node']['variant']['id']) {
                        $currentQuantity = $orderLineItem['node']['quantity'];
                        $availableQuantity = $orderLineItem['node']['variant']['inventoryQuantity'];
                        $newQuantity = $lineItem['qty'];

                        $lineItem['currentQuantity'] = $currentQuantity;

                        if ($newQuantity > $currentQuantity && $availableQuantity <= 0) {
                            $productTitle = $orderLineItem['node']['title'];

                            return response()->json([
                                'error' => true,
                                'message' => 'Product '.$productTitle.' is out of stock',
                            ]);
                        }
                    }
                }
            }
            unset($lineItem);

            $this->updateDraftOrder->execute($lineItems, $customer, $customerDraftOrder, $result['inventories']);
            $message = $this->generateMessageForUpdateOrder->execute($request->lineItems, $customerDraftOrder->order_id, $customer['name']);

            ActivityLog::create([
                'performer' => 'customer',
                'verb' => 'update',
                'message' => $message,
                'customer_id' => $request->customerId,
                'order_id' => $customerDraftOrder->order_id,
            ]);

            return response()->json([
                'error' => false,
                'message' => 'Draft Order updated successfully',
            ]);
        }
    }

    private function getAndMergePreviousDraftOrderLineItems(array $lineItems, string $orderId, Client $shopify)
    {
        $draftOrder = $shopify->getDraftOrder($orderId);

        // Flatten nested arrays if present
        $flattenedLineItems = [];
        foreach ($lineItems as $item) {
            if (is_array($item) && isset($item[0]) && is_array($item[0])) {
                $flattenedLineItems = array_merge($flattenedLineItems, $item);
            } else {
                $flattenedLineItems[] = $item;
            }
        }

        // Initialize merged items array
        $mergedLineItems = [];

        // First add existing draft order items
        foreach ($draftOrder['lineItems']['edges'] as $orderLineItem) {
            $variantId = $orderLineItem['node']['variant']['id'];
            $quantity = $orderLineItem['node']['quantity'];
            $mergedLineItems[$variantId] = [
                'variantId' => $variantId,
                'qty' => $quantity,
                'currentQuantity' => $quantity,
                'name' => $orderLineItem['node']['name'],
                'price' => $orderLineItem['node']['variant']['price'],
                'applied_discount' => null,
            ];

            if ($orderLineItem['node']['appliedDiscount'] != null) {
                $mergedLineItems[$variantId]['applied_discount'] = [
                    'description' => '',
                    'value' => (float) $orderLineItem['node']['appliedDiscount']['value'],
                    'valueType' => strtoupper($orderLineItem['node']['appliedDiscount']['valueType']),
                    'title' => $orderLineItem['node']['appliedDiscount']['title'],
                ];
            }
        }

        foreach ($flattenedLineItems as $newItem) {
            $variantId = $newItem['variantId'];
            if (isset($mergedLineItems[$variantId])) {
                $mergedLineItems[$variantId]['qty'] += $newItem['qty'];
                if (isset($newItem['applied_discount'])) {
                    $mergedLineItems[$variantId]['applied_discount'] = $newItem['applied_discount'];
                }
            } else {
                $mergedLineItems[$variantId] = [
                    'variantId' => $variantId,
                    'qty' => $newItem['qty'],
                    'currentQuantity' => 0, // New items don't have a previous quantity
                    'name' => $newItem['name'],
                    'price' => $newItem['price'] ?? null,
                    'applied_discount' => $newItem['applied_discount'] ?? null,
                ];
            }
        }

        return array_values($mergedLineItems);
    }
}
