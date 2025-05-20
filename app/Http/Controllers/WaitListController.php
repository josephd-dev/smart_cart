<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\WaitList;
use App\Models\DraftOrder;
use Illuminate\Http\Request;
use App\Actions\GetCustomerInfo;

class WaitListController extends Controller
{
    public function addProductFromFacebookToWishlist(Customer $customer, Request $request)
    {
        $request->validate([
            'product_id' => ['required', 'int'],
        ]);

        $customerLvl = $customer['level'] ?? null;
        if (! in_array($customerLvl, ['lvl4', 'lvl5'], true)) {
            return response()->json([
                'error' => true,
                'message' => "You're not eligible to add a product to the wait list.",
                'data' => null,
                'is_wait_list' => false,
            ]);
        }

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

    // public function reserveProductFromWaitList(Request $request)
    // {
    //     $request->validate([
    //         'product_id' => ['required', 'int'],
    //         'variant_id' => ['required', 'int'],
    //         'product_name' => ['required', 'string'],
    //         'variant_name' => ['required', 'string'],
    //     ]);

    //     $waitLists = WaitList::where('shopify_product_id', $request->product_id)->orderBy('created_at')->get();

    //     if ($waitLists->isEmpty()) {
    //         return response()->json([
    //             'error' => true,
    //             'message' => 'No waitlist entries found for this product.',
    //             'data' => null,
    //         ]);
    //     }

    //     foreach ($waitLists as $waitList) {
    //         $customerId = $waitList->facebookCustomer->shopify_id;
    //         $customerGid = 'gid://shopify/Customer/'.$customerId;

    //         $customerDraftOrder = DraftOrder::where('status', 'draft')
    //             ->where(function ($query) use ($customerId, $customerGid) {
    //                 $query->where('customer_shopify_id', $customerId)
    //                     ->orWhere('customer_shopify_id', $customerGid);
    //             })->first();

    //         $customerInfo = $this->getCustomerInfo->execute((string) $customerId);

    //         $productDetails = [
    //             'product_name' => $request->product_name,
    //             'variant_name' => $request->variant_name,
    //             'variant_id' => $request->variant_id,
    //         ];

    //         return $this->processReservation->execute($customerDraftOrder, $customerGid, $customerInfo, $productDetails, $waitList);
    //     }
    // }
}
