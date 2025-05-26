<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Customer;
use App\Models\WaitList;
use App\Models\DraftOrder;
use Illuminate\Http\Request;
use App\Clients\Shopify\Client;

class WaitListController extends Controller
{
    public function __construct(private Client $shopifyClient) {}

    public function index(string $customerId)
    {
        $customerGid = 'gid://shopify/Customer/'.$customerId;
        $customer = Customer::where('shopify_id', $customerGid)->first();
        if (! $customer) {
            return response()->json([
                'error' => true,
                'message' => 'Customer not found.',
                'data' => null,
            ]);
        }

        $waitLists = WaitList::where('customer_id', $customer->id)->oldest()->get();
        $productIds = $waitLists->pluck('shopify_product_id')->unique()->values()->toArray();

        $globalProductIds = array_map(fn ($id) => "gid://shopify/Product/{$id}", $productIds);
        $products = collect($this->shopifyClient->getProducts($globalProductIds));
        $productsById = $products->keyBy('id');

        $waitListWithProducts = $waitLists->map(function ($waitListItem) use ($productsById) {
            $gid = "gid://shopify/Product/{$waitListItem->shopify_product_id}";

            return [
                'waitlist_id' => $waitListItem->id,
                'shopify_product_id' => $waitListItem->shopify_product_id,
                'created_at' => $waitListItem->created_at->toDateTimeString(),
                'product' => $productsById->get($gid),
            ];
        });

        return response()->json([
            'error' => false,
            'message' => 'Wait list retrieved successfully.',
            'data' => $waitListWithProducts,
        ]);
    }

    public function addProductFromFacebookToWishlist(Customer $customer, Request $request)
    {
        $request->validate([
            'product_id' => ['required', 'int'],
        ]);
        $existingDraftOrder = DraftOrder::where('status', 'draft')->where('customer_shopify_id', $customer->shopify_id)->latest()->first();
        if ($existingDraftOrder) {
            $shopifyDraftOrder = $this->shopifyClient->getDraftOrder($existingDraftOrder->order_id);
            $expirationDate = $shopifyDraftOrder['reserveInventoryUntil'] ? Carbon::parse($shopifyDraftOrder['reserveInventoryUntil']) : null;
            $now = Carbon::now();

            if ($expirationDate === null || $expirationDate < $now) {
                return response()->json([
                    'error' => true,
                    'message' => 'Your reserve timer has ended. Your items are no longer guaranteed.',
                    'data' => null,
                    'is_wait_list' => false,
                ]);
            }
        }
        // $customerLvl = $customer['level'] ?? null;
        // if (! in_array($customerLvl, ['lvl4', 'lvl5'], true)) {
        //     return response()->json([
        //         'error' => true,
        //         'message' => "You're not eligible to add a product to the wait list.",
        //         'data' => null,
        //         'is_wait_list' => false,
        //     ]);
        // }

        WaitList::create([
            'customer_id' => $customer->id,
            'shopify_product_id' => $request->product_id,
        ]);

        return response()->json([
            'error' => false,
            'message' => 'Product have been added to the wait list.',
            'data' => [
                'product_id' => $request->product_id,
                'customer_id' => $customer->id,
                'created_at' => now(),
            ],
            'is_wait_list' => true,
        ]);
    }
}
