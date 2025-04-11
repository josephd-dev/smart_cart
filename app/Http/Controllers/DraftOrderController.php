<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Customer;
use App\Models\DraftOrder;
use Illuminate\Http\Request;
use App\Clients\Shopify\Client;
use App\Actions\ManageDraftOrder;
use App\Exceptions\DraftOrderException;
use App\Http\Requests\DraftOrderRequest;
use App\Actions\DeleteOrderIfNoLineItemFound;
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
            $customerGid = 'gid://shopify/Customer/'.$request->customerId;
            $existingDraftOrder = DraftOrder::where('status', 'draft')->where('customer_shopify_id', $customerGid)->first();
            $customer = Customer::where('shopify_id', $customerGid)->first();
            if (! $customer || ! $customer->level) {
                return response()->json([
                    'error' => true,
                    'message' => 'You cannot reserve items.',
                ]);
            }
            $shopifyDraftOrder = $existingDraftOrder ? $this->shopifyClient->getDraftOrder($existingDraftOrder->order_id) : null;
            $result = $this->manageDraftOrder->execute($request->lineItems, $existingDraftOrder, $shopifyDraftOrder, $customer);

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
                'status' => false,
                'error' => true,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    // public function reservedProductFromFacebook(FacebookCustomer $facebookCustomer, Request $request, Client $shopify)
    // {
    //     $request->validate([
    //         'product_id' => ['required', 'int'],
    //     ]);
    //     $productGid = 'gid://shopify/Product/'.$request->product_id;
    //     $productDetails = $shopify->getProduct($productGid);
    //     $lineItem = [[
    //         'variantId' => $productDetails['variants']['nodes'][0]['id'],
    //         'qty' => 1,
    //         'name' => $productDetails['variants']['nodes'][0]['title'],
    //         'product_name' => $productDetails['title'],
    //     ]];
    //     $newDraftOrder = true;
    //     $customerDraftOrder = DraftOrder::where('customer_shopify_id', $facebookCustomer->shopify_id)->orWhere('customer_shopify_id', 'gid://shopify/Customer/'.$facebookCustomer->shopify_id)->where('status', 'draft')->first();
    //     if ($customerDraftOrder) {
    //         $newDraftOrder = false;
    //     }
    //     $result = $this->createOrUpdateDraftOrder($lineItem, (string) $facebookCustomer->shopify_id, $shopify);

    //     if (isset($result['lowStock'])) {
    //         return response()->json([
    //             'error' => $result['error'],
    //             'message' => 'We could not reserve this product because it is out of stock',
    //         ]);
    //     }

    //     $message = 'The product has been reserved.';
    //     if ($newDraftOrder) {
    //         $message .= 'And your invoice has been started.';
    //     }
    //     \info('returning message', [$message]);

    //     return response()->json([
    //         'error' => $result['error'],
    //         'message' => $message,
    //         'image_url' => $productDetails['featuredImage']['url'],

    //     ]);
    // }

    public function update(DraftOrderRequest $request, DeleteOrderIfNoLineItemFound $deleteOrderIfNoLineItemFound)
    {
        $validated = $request->validated();
        try {
            $customerId = $validated['customerId'];
            $lineItems = $validated['lineItems'] ?? [];
            if (empty($lineItems)) {
                $deleteOrderIfNoLineItemFound->execute($customerId);

                return response()->json([
                    'error' => false,
                    'message' => 'Draft Order deleted successfully',
                ]);
            }

            $customerGid = 'gid://shopify/Customer/'.$customerId;
            $customer = Customer::where('shopify_id', $customerGid)->first();

            if (! $customer || ! $customer->level) {
                return response()->json([
                    'error' => true,
                    'message' => 'You cannot reserve items',
                ]);
            }

            $existingDraftOrder = DraftOrder::where('status', 'draft')->where('customer_shopify_id', $customerGid)->first();
            $shopifyDraftOrder = $existingDraftOrder ? $this->shopifyClient->getDraftOrder($existingDraftOrder->order_id) : null;

            $result = $this->manageDraftOrder->execute($lineItems, $existingDraftOrder, $shopifyDraftOrder, $customer);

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
                'status' => false,
                'error' => true,
                'message' => $e->getMessage(),
            ], 400);
        }
    }
}
