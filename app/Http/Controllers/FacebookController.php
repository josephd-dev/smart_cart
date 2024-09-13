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

        return response()->json([
            'error' => false,
            'data' => $customerFacebookAccount->only(['name', 'shopify_id', 'facebook_id']),
            'message' => 'Facebook account details saved successfully',
        ]);
    }
}
