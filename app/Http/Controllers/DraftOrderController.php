<?php

namespace App\Http\Controllers;

use App\Actions\CreateDraftOrder;
use App\Actions\DeleteOrderIfNoLineItemFound;
use App\Actions\GenerateMessageForUpdateOrder;
use App\Actions\GetCustomerInfo;
use App\Actions\UpdateDraftOrder;
use App\Clients\Shopify\Client;
use App\Models\ActivityLog;
use App\Models\CustomerFacebookAccount;
use App\Models\DraftOrder;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DraftOrderController extends Controller
{
    public function index(string $customerId, Client $shopify, GetCustomerInfo $getCustomerInfo)
    {
        info('enter');
        info('enter here');
        $customerDraftOrder = DraftOrder::where('customer_shopify_id', $customerId)
            ->where('status', 'draft')
            ->first();
        info('Checking draft order of '.$customerId);

        $customer = $getCustomerInfo->execute($customerId);

        $customerLvl = $customer['lvlFound'];
        $setting = Setting::first();
        $levelHours = $setting->$customerLvl;

        info('level hours'.$levelHours);
        if (! $customerDraftOrder) {
            return response()->json([
                'error' => false,
                'error_message' => 'Draft order not found.',
                'data' => [
                    'levelHours' => $levelHours,
                ],
            ]);
        }

        $draftOrder = $shopify->getDraftOrder($customerDraftOrder->order_id);
        $lineItems = $this->getProductImagesAndSubTotals($draftOrder['line_items'], $shopify);

        $draftOrder['line_items'] = $lineItems;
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

    private function getProductImagesAndSubTotals(array $lineItems, Client $shopify)
    {
        $productIds = [];
        foreach ($lineItems as $lineItem) {
            $productIds[] = $lineItem['product_id'];
        }

        $productIds = implode(',', $productIds);
        $productDetails = $shopify->getMultipleProduct($productIds);

        foreach ($lineItems as $index => $lineItem) {

            $totalPrice = $lineItem['quantity'] * $lineItem['price'];
            $subTotal = $totalPrice;
            if (isset($lineItem['applied_discount'])) {
                $subTotal -= $lineItem['applied_discount']['amount'];
            }

            $lineItems[$index]['total_price'] = $totalPrice;
            $lineItems[$index]['sub_total'] = $subTotal;

            foreach ($productDetails as $product) {
                if ($product['id'] == $lineItem['product_id']) {
                    $lineItems[$index]['product_image'] = $product['image']['src'] ?? '';
                }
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

        $result = $this->createOrUpdateDraftOrder($request->lineItems, $request->customerId, $shopify);

        return response()->json([
            'error' => $result['error'],
            'message' => $result['message'],
        ]);
    }

    public function reservedProductFromFacebook(Request $request, Client $shopify)
    {
        info('product reserved request come');

        $request->validate([
            'name' => ['required', 'string'],
            'product_id' => ['required'],
        ]);

        $customerFacebookAccount = CustomerFacebookAccount::where('name', $request->string('name'))->first();
        if (! $customerFacebookAccount) {
            $accountLink = 'https://www.hotsy-totsy.com/';

            return response()->json([
                'error' => true,
                'message' => 'Your Hotsy-Totsy account is not connected with your Facebook account. Please authorize by clicking here',
                'data' => [
                    'accountLink' => $accountLink,
                ],
            ]);
        }

        $productDetails = $shopify->getProduct($request->product_id);

        $lineItem = [[
            'variantId' => $productDetails['variants'][0]['id'],
            'qty' => 1,
            'name' => $productDetails['variants'][0]['title'],
        ]];

        $newDraftOrder = true;
        $customerDraftOrder = DraftOrder::where('customer_shopify_id', $customerFacebookAccount->shopify_id)
            ->where('status', 'draft')
            ->exists();
        \logger()->info('draft order found ', ['status' => $customerDraftOrder]);
        if ($customerDraftOrder) {
            $newDraftOrder = false;
        }

        $result = $this->createOrUpdateDraftOrder($lineItem, (string) $customerFacebookAccount->shopify_id, $shopify);

        if (isset($result['lowStock'])) {
            return response()->json([
                'error' => $result['error'],
                'message' => 'We could not reserve this product because it is out of stock',
            ]);
        }

        $message = "The product {$productDetails['title']} has been reserved.";
        if ($newDraftOrder) {
            $message .= 'And your invoice has been started.';
        }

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
        $getCustomerInfo = app(GetCustomerInfo::class);
        $customer = $getCustomerInfo->execute($customerId);

        if ($customer['lvlFound'] == null) {
            return [
                'error' => true,
                'message' => 'You cannot reserve items',
            ];
        }

        $customerDraftOrder = DraftOrder::where('customer_shopify_id', $customerId)
            ->where('status', 'draft')
            ->first();

        if (! $customerDraftOrder) {
            $createDraftOrder = app(CreateDraftOrder::class);
            $draftOrder = $createDraftOrder->execute($lineItems, $customer);
            $message = $this->generateMessageForOrderCreate($customer['name'], $lineItems);

            ActivityLog::create([
                'performer' => 'customer',
                'verb' => 'add',
                'customer_id' => $customerId,
                'message' => $message,
                'order_id' => $draftOrder->order_id,
            ]);

            return [
                'error' => false,
                'message' => 'Draft Order created successfully',
            ];
        } else {
            $updateDraftOrder = app(UpdateDraftOrder::class);
            $lineItems = $this->getAndMergePreviousDraftOrderLineItems($lineItems, $customerDraftOrder->order_id, $shopify);
            $updateDraftOrder->execute($lineItems, $customer, $customerDraftOrder);
            $message = $this->generateMessageForOrderCreate($customer['name'], $lineItems);

            ActivityLog::create([
                'performer' => 'customer',
                'verb' => 'update',
                'message' => $message,
                'customer_id' => $customerId,
                'order_id' => $customerDraftOrder->order_id,
            ]);

            return [
                'error' => false,
                'message' => 'Draft Order updated successfully',
            ];
        }
    }

    private function checkStockAvailabilitiesOfVariants(array $lineItems, string $customerId, Client $shopify, bool $calcQtyDifference)
    {
        $customerDraftOrder = DraftOrder::where('customer_shopify_id', $customerId)
            ->where('status', 'draft')
            ->first();

        $draftOrder = null;
        if ($customerDraftOrder) {
            $draftOrder = $shopify->getDraftOrder($customerDraftOrder->order_id);
        }

        foreach ($lineItems as $lineItem) {
            $shopifyVariant = $shopify->getProductVariant($lineItem['variantId']);

            $differenceQty = $lineItem['qty'];
            if ($draftOrder != null && $calcQtyDifference) {
                foreach ($draftOrder['line_items'] as $orderLineItem) {
                    if ($orderLineItem['variant_id'] == $lineItem['variantId']) {
                        $differenceQty = $lineItem['qty'] - $orderLineItem['quantity'];
                    }
                }
            }

            if ($shopifyVariant['inventory_quantity'] < $differenceQty) {
                $product = $shopify->getProduct($shopifyVariant['product_id']);

                $activityMessage = 'Customer want to add product '.$product['title'].' quantity '.$differenceQty.' but has available stock quantity '.$shopifyVariant['inventory_quantity'];
                ActivityLog::create([
                    'performer' => 'customer',
                    'verb' => 'add',
                    'customer_id' => $customerId,
                    'message' => '',
                    'order_id' => $activityMessage,
                ]);

                return ['status' => false, 'message' => 'Product '.$product['title'].' has available stock quantity '.$shopifyVariant['inventory_quantity']];
            }
        }

        return ['status' => true];
    }

    private function generateMessageForOrderCreate(string $customerName, array $lineItems): string
    {
        $message = 'Customer  '.$customerName.' has reserved '.count($lineItems).' products.';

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

                    $appliedDiscount = [
                        'description' => '',
                        'value' => (float) $lineItem['applied_discount']['value'],
                        'amount' => $lineItem['applied_discount']['amount'],
                        'valueType' => strtoupper($lineItem['applied_discount']['value_type']),
                        'title' => $lineItem['applied_discount']['title'],
                    ];
                    $lineItems[$index]['applied_discount'] = $appliedDiscount;
                }

            }
            $message = $generateMessageForUpdateOrder->execute($request->lineItems, $customerDraftOrder->order_id, $customer['name']);

            $updateDraftOrder->execute($lineItems, $customer, $customerDraftOrder);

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
        foreach ($draftOrder['line_items'] as $lineItem) {
            $appliedDiscount = null;
            if ($lineItem['applied_discount'] != null) {

                $appliedDiscount = [
                    'description' => '',
                    'value' => (float) $lineItem['applied_discount']['value'],
                    'amount' => $lineItem['applied_discount']['amount'],
                    'valueType' => strtoupper($lineItem['applied_discount']['value_type']),
                    'title' => $lineItem['applied_discount']['title'],
                ];
            }

            $lineItems[] = [
                'variantId' => $lineItem['variant_id'],
                'qty' => $lineItem['quantity'],
                'appliedDiscount' => $appliedDiscount,
                'price' => $lineItem['price'],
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
