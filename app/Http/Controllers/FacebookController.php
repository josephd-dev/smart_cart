<?php

namespace App\Http\Controllers;

use App\Models\CustomerFacebookAccount;
use Illuminate\Http\Request;

class FacebookController extends Controller
{
    public function show(CustomerFacebookAccount $customerFacebookAccount)
    {
        return response()->json([
            'error' => false,
            'data' => $customerFacebookAccount->only(['name', 'shopify_id', 'facebook_id']),
        ]);
    }

    public function store(Request $request)
    {
        $facebookAccountAttrs = $request->validate([
            'name' => ['string', 'required'],
            'shopify_id' => ['int', 'required'],
            'facebook_id' => ['int', 'required'],
        ]);

        $customerFacebookAccount = CustomerFacebookAccount::updateOrCreate(['shopify_id' => $facebookAccountAttrs['shopify_id']], $facebookAccountAttrs);

        $getCustomerInfo = app(GetCustomerInfo::class);
        $customer = $getCustomerInfo->execute($request->customer_shopify_id);

        $tagsArray = explode(',', $customer['tags']);
        $tagsArray = array_filter($tagsArray, function ($tag) {
            return strpos(trim($tag), 'fb_') !== 0; // trim to remove leading/trailing spaces
        });
        $tagsArray[] = 'fb_'.$request->customer_facebook_id;

        $customerTags = implode(',', array_map('trim', $tagsArray)); // ensure no extra spaces

        $payload = ['customer' => [
            'id' => $request->customer_shopify_id,
            'tags' => $customerTags,
        ]];

        $shopify->updateCustomer($request->customer_shopify_id, $payload);

        return response()->json([
            'error' => false,
            'data' => $customerFacebookAccount->only(['name', 'shopify_id', 'facebook_id']),
            'message' => 'Facebook account details saved successfully',
        ]);
    }
}
