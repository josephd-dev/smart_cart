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
        private GetCustomerInfo $getCustomerInfo
    ) {}

    public function index(string $customerId, Client $shopify, GetCustomerInfo $getCustomerInfo)
    {
        $customerDraftOrder = DraftOrder::where('customer_shopify_id', $customerId)
            ->where('status', 'draft')
            ->first();

        if (! $customerDraftOrder) {
            return response()->json([
                'error' => true,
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
        $draftOrder = $this->getProcessedDraftOrder($customerDraftOrder->order_id, $shopify);

        /*$removedLineItems = [];
        $updatedLineItems = [];

        foreach ($draftOrder['lineItems'] as $lineItem) {
            $availableQuantity = $lineItem['node']['availableQuantity'];
            if (isset($lineItem['node']['appliedDiscount']['amountSet'])) {
                unset($lineItem['node']['appliedDiscount']['amountSet']);
            }

            if ($availableQuantity < 0) {
                $removedLineItems[] = $lineItem;
            } else {
                $updatedLineItems[] = [
                    'title' => $lineItem['node']['title'],
                    'variantId' => $lineItem['node']['variant']['id'],
                    'qty' => $lineItem['node']['quantity'],
                    'applied_discount' => $lineItem['node']['appliedDiscount'] ?? null,
                ];
            }
        }

        if (! empty($updatedLineItems)) {
            $existingDraftOrder = $this->fetchDraftOrder->execute($customerId);
            $this->updateDraftOrder->execute($updatedLineItems, $customer, $existingDraftOrder);
        }

        // Refresh the draft order
        $draftOrder = $this->getProcessedDraftOrder($customerDraftOrder->order_id, $shopify);*/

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

    private function getProcessedDraftOrder(string $orderId, Client $shopify)
    {
        $draftOrder = $shopify->getDraftOrder($orderId);
        $draftOrder['lineItems'] = $this->getProductImagesAndSubTotals($draftOrder['lineItems'], $shopify);

        return $draftOrder;
    }

    private function getProductImagesAndSubTotals(array $lineItems, Client $shopify): array
    {
        // $productIds = $this->extractProductIds($lineItems);

        // $productDetails = $shopify->getMultipleProduct(implode(',', $productIds));

        // $lineItems = $this->updateLineItemsWithProductImages($lineItems, $productDetails);
        // $lineItems = $this->updateLineItemsWithAvailableQuantities($lineItems, $shopify);

        return $lineItems['edges'];
    }

    private function extractProductIds(array $lineItems): array
    {
        $productIds = [];
        foreach ($lineItems as $lineItem) {
            foreach ($lineItem as $item) {
                $productIds[] = preg_replace('/\D/', '', $item['node']['product']['id']);
            }
        }

        return $productIds;
    }

    private function updateLineItemsWithProductImages(array $lineItems, array $productDetails): array
    {
        foreach ($lineItems as &$lineItem) {
            foreach ($lineItem as &$item) {
                $productId = preg_replace('/\D/', '', $item['node']['product']['id']);
                foreach ($productDetails as $product) {
                    if ($product['id'] == $productId) {
                        $item['node']['product_image'] = $product['image']['src'] ?? '';
                    }
                }
            }
        }

        return $lineItems;
    }

    private function updateLineItemsWithAvailableQuantities(array $lineItems, Client $shopify): array
    {
        foreach ($lineItems as &$lineItem) {
            foreach ($lineItem as &$item) {
                $variantId = preg_replace('/\D/', '', $item['node']['variant']['id']);
                $shopifyVariant = $shopify->getProductVariant($variantId);
                $item['node']['availableQuantity'] = $shopifyVariant['inventory_quantity'] ?? 0;
            }
        }

        return $lineItems;
    }

    public function create(Request $request, Client $shopify)
    {
        $request->validate([
            'customerId' => ['required'],
            'lineItems' => ['required', 'array'],
            'lineItems.*.variantId' => ['required'],
            'lineItems.*.name' => ['required', 'string'],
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
        \logger()->debug('Product reserve request', $request->all());
        $request->validate([
            'product_id' => ['required', 'int'],
        ]);

        $productDetails = $shopify->getProduct($request->product_id);
        \info("productDetails to reserve", [$productDetails]);
        $lineItem = [[
            'variantId' => "gid://shopify/ProductVariant/" . $productDetails['variants'][0]['id'],
            'qty' => 1,
            'name' => $productDetails['variants'][0]['title'],
        ]];
        \info("lineItem to reserve", [$lineItem]);

        $newDraftOrder = true;
        \info("facebookCustomer", [$facebookCustomer]);
        $customerDraftOrder = DraftOrder::where('customer_shopify_id', $facebookCustomer->shopify_id)
            ->where('status', 'draft')
            ->exists();

        if ($customerDraftOrder) {
            $newDraftOrder = false;
        }
        \info("newDraftOrder", [$newDraftOrder]);
        \info("customerDraftOrder", [$customerDraftOrder]);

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
        \info("returning message", [$message]);
        return response()->json([
            'error' => $result['error'],
            'message' => $message,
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

        \info("Customer Info", [$customer]);
        \info("Line Items", [$lineItems]);
        $existingDraftOrder = $this->fetchDraftOrder->execute($customerId);
        if ($existingDraftOrder) {
            \info("Adding in existing draft order" . $existingDraftOrder->order_id . " of customer " . $customerId);
            $lineItems = $this->getAndMergePreviousDraftOrderLineItems($lineItems, $existingDraftOrder->order_id, $shopify);
            $this->updateDraftOrder->execute($lineItems, $customer, $existingDraftOrder);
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
        $draftOrder = $this->createDraftOrder->execute($lineItems, $customer);
        \info("Created draft order" . $draftOrder->order_id . " of customer " . $customerId);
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

    private function checkStockAvailabilitiesOfVariants(array $lineItems, string $customerId, Client $shopify, bool $calcQtyDifference)
    {
        $customerDraftOrder = DraftOrder::where('customer_shopify_id', $customerId)->where('status', 'draft')->first();
        $draftOrder = null;
        if ($customerDraftOrder) {
            $draftOrder = $shopify->getDraftOrder($customerDraftOrder->order_id);
        }

        foreach ($lineItems as $lineItem) {

            $variant_id = preg_replace('/\D/', '', $lineItem['variantId']);
            $shopifyVariant = $shopify->getProductVariant($variant_id);
            $differenceQty = $lineItem['qty'];
            if ($draftOrder != null && $calcQtyDifference) {
                foreach ($draftOrder['lineItems']['edges'] as $orderLineItem) {
                    $variantId = preg_replace('/\D/', '', $orderLineItem['node']['variant']['id']);
                    if ($variantId == $lineItem['variantId']) {
                        $differenceQty = $lineItem['qty'] - $orderLineItem['node']['quantity'];
                    }
                }
            }
            if ($shopifyVariant['inventory_quantity'] < 0) {
                $product = $shopify->getProduct($shopifyVariant['product_id']);
                $activityMessage = 'Customer want to add product ' . $product['title'] . ' quantity ' . $differenceQty . ' but has available stock quantity ' . $shopifyVariant['inventory_quantity'];
                ActivityLog::create([
                    'performer' => 'customer',
                    'verb' => 'add',
                    'customer_id' => $customerId,
                    'message' => '',
                    'order_id' => $activityMessage,
                ]);

                return ['status' => false, 'message' => 'Product ' . $product['title'] . ' has available stock quantity ' . $shopifyVariant['inventory_quantity']];
            }
        }

        return ['status' => true];
    }

    private function generateMessageForOrderCreate(string $customerName, array $lineItems): string
    {
        $message = 'Customer ' . $customerName . ' has reserved the following products: ';
        $itemDetails = [];
        foreach ($lineItems as $lineItem) {

            $itemDetails[] = $lineItem['name'] ?? 'Default title' . ' (Qty: ' . $lineItem['qty'] . ')';
        }

        $message .= implode('<br/> ', $itemDetails);

        return $message;
    }

    public function update(Request $request, Client $shopify, DeleteOrderIfNoLineItemFound $deleteOrderIfNoLineItemFound, GetCustomerInfo $getCustomerInfo)
    {
        $request->validate([
            'customerId' => ['required'],
            'lineItems' => ['nullable', 'array'],
            'lineItems.*.variantId' => ['nullable'],
            'lineItems.*.qty' => ['nullable', 'numeric'],
            'lineItems.*.name' => ['required', 'string'],
        ]);

        $result = $this->checkStockAvailabilitiesOfVariants($request->lineItems, $request->customerId, $shopify, true);
        if (! $result['status']) {
            return response()->json([
                'error' => true,
                'message' => $result['message'],
            ]);
        }

        if (empty($request->lineItems)) {
            $deleteOrderIfNoLineItemFound->execute($request->customerId);

            return response()->json([
                'error' => false,
                'message' => 'Draft Order deleted successfully',
            ]);
        }

        $customer = $getCustomerInfo->execute($request->customerId);

        if ($customer['lvlFound'] == null) {
            return response()->json([
                'error' => true,
                'message' => 'You cannot reserve items',
            ]);
        }

        $customerDraftOrder = DraftOrder::where('customer_shopify_id', $request->customerId)
            ->where('status', 'draft')
            ->first();
        if (! $customerDraftOrder) {
            $createDraftOrder = app(CreateDraftOrder::class);
            $createDraftOrder->execute($request->lineItems, $customer);

            return response()->json([
                'error' => false,
                'message' => 'Draft Order created successfully',
            ]);
        } else {
            $updateDraftOrder = app(UpdateDraftOrder::class);
            $generateMessageForUpdateOrder = app(GenerateMessageForUpdateOrder::class);

            $lineItems = $request->lineItems;
            foreach ($lineItems as $index => $lineItem) {
                if ($lineItem['applied_discount'] != null) {
                    \info("lineItem in update", [$lineItem]);
                    unset($lineItem['applied_discount']['amountSet']);
                    // lineItem = [
                    //     {
                    //       "variantId": "gid://shopify/ProductVariant/45823003394306",
                    //       "qty": 1,
                    //       "name": "*Ordered 1/30* Paparazzi ♥ Planned Polka Dots - White ♥ Bracelet",
                    //       "applied_discount": {
                    //         "title": null,
                    //         "description": null,
                    //         "value": 5,
                    //         "valueType": "FIXED_AMOUNT",
                    //         "amountSet": {
                    //           "shopMoney": { "amount": "5.0", "currencyCode": "USD" },
                    //           "presentmentMoney": { "amount": "5.0", "currencyCode": "USD" }
                    //         }
                    //       }
                    //     }
                    //   ]

                    $appliedDiscount = [
                        'description' => '',
                        'value' => (float) $lineItem['applied_discount']['value'],
                        // 'amountSet' => $lineItem['applied_discount']['amountSet'],
                        'valueType' => strtoupper($lineItem['applied_discount']['valueType']),
                        'title' => $lineItem['applied_discount']['title'],
                    ];
                    $lineItems[$index]['applied_discount'] = $appliedDiscount;
                }
            }
            $updateDraftOrder->execute($lineItems, $customer, $customerDraftOrder);
            $message = $generateMessageForUpdateOrder->execute($request->lineItems, $customerDraftOrder->order_id, $customer['name']);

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
        foreach ($draftOrder['lineItems']['edges'] as $lineItem) {
            if ($lineItem['node']['appliedDiscount'] != null) {
                $appliedDiscount = [
                    'description' => '',
                    'value' => (float) $lineItem['node']['appliedDiscount']['value'],
                    // 'amountSet' => $lineItem['node']['appliedDiscount']['amountSet'],
                    'valueType' => strtoupper($lineItem['node']['appliedDiscount']['valueType']),
                    'title' => $lineItem['node']['appliedDiscount']['title'],
                ];
            }

            $lineItems[] = [
                'variantId' => $lineItem['node']['variant']['id'],
                'qty' => $lineItem['node']['quantity'],
                'appliedDiscount' => $appliedDiscount ?? null,
                'price' => $lineItem['node']['variant']['price'],
            ];
        }
        $mergedLineItems = [];
        foreach ($lineItems as $item) {
            $variantId = $item['variantId'];
            $qty = $item['qty'];
            if (isset($mergedLineItems[$variantId])) {
                $mergedLineItems[$variantId]['qty'] += $qty;
                if ($item['appliedDiscount'] != null) {
                    $discountData = $item['appliedDiscount'];
                    if ($discountData['valueType'] == 'PERCENTAGE') {
                        $discountData['amount'] = (($item['price'] * $discountData['value']) / 100) * $mergedLineItems[$variantId]['qty'];
                    } else {
                        $discountData['amount'] = $discountData['value'] * $mergedLineItems[$variantId]['qty'];
                    }

                    $mergedLineItems[$variantId]['appliedDiscount'] = $discountData;
                }
            } else {
                $mergedLineItems[$variantId]['qty'] = $qty;
                $mergedLineItems[$variantId]['appliedDiscount'] = $item['appliedDiscount'] ?? null;
            }
        }

        return array_map(function ($variantId, $mergedLineItems) {
            return ['variantId' => $variantId, 'qty' => $mergedLineItems['qty'], 'applied_discount' => $mergedLineItems['appliedDiscount']];
        }, array_keys($mergedLineItems), $mergedLineItems);
    }
}
