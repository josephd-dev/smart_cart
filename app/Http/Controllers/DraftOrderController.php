<?php

namespace App\Http\Controllers;

use App\Actions\CreateDraftOrder;
use App\Actions\DeleteOrderIfNoLineItemFound;
use App\Actions\UpdateDraftOrder;
use App\Clients\Shopify\Client;
use App\Models\ActivityLog;
use App\Models\DraftOrder;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DraftOrderController extends Controller
{
    public function index(string $customerId, Client $shopify)
    {
        $customerDraftOrder = DraftOrder::where('customer_shopify_id', $customerId)
            ->where('status', 'draft')
            ->first();

        if (! $customerDraftOrder) {
            return response()->json([
                'error' => false,
                'error_message' => 'Draft order not found.',
            ]);
        }

        $draftOrder = $shopify->getDraftOrder($customerDraftOrder->order_id);
        $lineItems = $this->getProductImages($draftOrder['line_items'], $shopify);

        $draftOrder['line_items'] = $lineItems;
        $customerLvl = $this->getCustomerLvl($customerId, $shopify);

        $setting = Setting::first();
        $levelHours = $setting->$customerLvl;
        $orderCreatedAt = Carbon::parse($customerDraftOrder->created_at);
        $expiryTime = $orderCreatedAt->copy()->addHours($levelHours);

        return response()->json([
            'error' => false,
            'data' => [
                'draftOrder' => $draftOrder,
                'created_at' => $orderCreatedAt->toDateTimeString(),
                'expire_at' => $expiryTime->toDateTimeString(),
            ],
        ]);
    }

    private function getProductImages(array $lineItems, Client $shopify)
    {
        $productIds = [];
        foreach ($lineItems as $lineItem) {
            $productIds[] = $lineItem['product_id'];
        }

        $productIds = implode(',', $productIds);
        $productDetails = $shopify->getMultipleProduct($productIds);

        foreach ($lineItems as $index => $lineItem) {
            foreach ($productDetails as $product) {
                if ($product['id'] == $lineItem['product_id']) {
                    $lineItems[$index]['product_image'] = $product['image']['src'];
                }
            }
        }

        return $lineItems;
    }

    private function getCustomerLvl(string $customerId, Client $shopify)
    {
        $customerDetails = $shopify->getCustomerDetails($customerId);
        $tags = array_map('trim', explode(',', $customerDetails['tags']));

        $lvlFound = null;
        $levels = ['lvl1', 'lvl2', 'lvl3', 'lvl4', 'lvl5'];

        foreach ($tags as $tag) {
            if (in_array($tag, $levels)) {
                $lvlFound = $tag;
                break;
            }
        }

        return $lvlFound;
    }

    public function create(Request $request, Client $shopify)
    {
        $request->validate([
            'customerId' => ['required'],
            'lineItems' => ['required', 'array'],
            'lineItems.*.variantId' => ['required'],
            'lineItems.*.qty' => ['required', 'numeric'],
        ]);

        $lvlFound = $this->getCustomerLvl($request->customerId, $shopify);
        if ($lvlFound == null) {
            return response()->json([
                'error' => true,
                'message' => 'You cannot reserve items',
            ]);
        }

        $customerDraftOrder = DraftOrder::where('customer_shopify_id', $request->customerId)
            ->where('status', 'draft')
            ->first();

        $customer = ['customerId' => $request->customerId, 'customerLvl' => $lvlFound];
        if (! $customerDraftOrder) {
            $createDraftOrder = app(CreateDraftOrder::class);
            $draftOrder = $createDraftOrder->execute($request->lineItems, $customer);

            ActivityLog::create([
                'performer' => 'customer',
                'verb' => 'add',
                'customer_id' => $request->customerId,
                'order_id' => $draftOrder->order_id,
            ]);

            return response()->json([
                'error' => false,
                'message' => 'Draft Order created successfully',
            ]);
        } else {
            $updateDraftOrder = app(UpdateDraftOrder::class);
            $lineItems = $this->getAndMergePreviousDraftOrderLineItems($request->lineItems, $customerDraftOrder->order_id, $shopify);
            $updateDraftOrder->execute($lineItems, $customer, $customerDraftOrder);

            ActivityLog::create([
                'performer' => 'customer',
                'verb' => 'update',
                'customer_id' => $request->customerId,
                'order_id' => $customerDraftOrder->order_id,
            ]);

            return response()->json([
                'error' => false,
                'message' => 'Draft Order updated successfully',
            ]);
        }

    }

    public function update(Request $request, Client $shopify, DeleteOrderIfNoLineItemFound $deleteOrderIfNoLineItemFound)
    {
        $request->validate([
            'customerId' => ['required'],
            'lineItems' => ['nullable', 'array'],
            'lineItems.*.variantId' => ['nullable'],
            'lineItems.*.qty' => ['nullable', 'numeric'],
        ]);

        if (empty($request->lineItems)) {
            $deleteOrderIfNoLineItemFound->execute($request->customerId);

            return response()->json([
                'error' => false,
                'message' => 'Draft Order deleted successfully',
            ]);
        }

        $customerDetails = $shopify->getCustomerDetails($request->customerId);
        $tags = array_map('trim', explode(',', $customerDetails['tags']));

        $lvlFound = null;
        $levels = ['lvl1', 'lvl2', 'lvl3', 'lvl4', 'lvl5'];

        foreach ($tags as $tag) {
            if (in_array($tag, $levels)) {
                $lvlFound = $tag;
                break;
            }
        }

        if ($lvlFound == null) {
            return response()->json([
                'error' => true,
                'message' => 'You cannot reserve items',
            ]);
        }

        $customerDraftOrder = DraftOrder::where('customer_shopify_id', $request->customerId)
            ->where('status', 'draft')
            ->first();

        $customer = ['customerId' => $request->customerId, 'customerLvl' => $lvlFound];
        if (! $customerDraftOrder) {
            $createDraftOrder = app(CreateDraftOrder::class);
            $createDraftOrder->execute($request->lineItems, $customer);

            return response()->json([
                'error' => false,
                'message' => 'Draft Order created successfully',
            ]);
        } else {
            $updateDraftOrder = app(UpdateDraftOrder::class);
            $updateDraftOrder->execute($request->lineItems, $customer, $customerDraftOrder);

            ActivityLog::create([
                'performer' => 'customer',
                'verb' => 'update',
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
            $lineItems[] = [
                'variantId' => $lineItem['variant_id'],
                'qty' => $lineItem['quantity'],
            ];
        }

        $mergedLineItems = [];
        foreach ($lineItems as $item) {
            $variantId = $item['variantId'];
            $qty = $item['qty'];

            if (isset($mergedLineItems[$variantId])) {
                $mergedLineItems[$variantId] += $qty;
            } else {
                $mergedLineItems[$variantId] = $qty;
            }
        }

        return array_map(function ($variantId, $qty) {
            return ['variantId' => $variantId, 'qty' => $qty];
        }, array_keys($mergedLineItems), $mergedLineItems);
    }
}
