<?php

namespace App\Http\Controllers;

use App\Models\WaitList;
use Illuminate\Http\Request;
use App\Actions\GetCustomerInfo;
use App\Models\FacebookCustomer;

class WishlistController extends Controller
{
    public function __construct(private GetCustomerInfo $getCustomerInfo) {}

    public function addProductFromFacebookToWishlist(FacebookCustomer $facebookCustomer, Request $request)
    {
        $request->validate([
            'product_id' => ['required', 'int'],
        ]);

        $customerInfo = $this->getCustomerInfo->execute((string) $facebookCustomer->shopify_id);
        $customerLvl = $customerInfo['lvlFound'] ?? null;

        if (! in_array($customerLvl, ['lvl4', 'lvl5'], true)) {
            return response()->json([
                'error' => true,
                'message' => 'We could not reserve this product because it is out of stock',
                'data' => null,
                'is_wait_list' => false,
            ]);
        }

        WaitList::create([
            'facebook_customer_id' => $facebookCustomer->id,
            'shopify_product_id' => $request->product_id,
        ]);

        return response()->json([
            'error' => false,
            'message' => 'Product have been added to the wait list.',
            'data' => [
                'product_id' => $request->product_id,
                'customer_id' => $facebookCustomer->id,
                'created_at' => now(),
            ],
            'is_wait_list' => true,
        ]);
    }
}
