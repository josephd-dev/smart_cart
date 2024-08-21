<?php

namespace App\Http\Controllers;

use App\Models\CustomerFacebookDetails;
use Illuminate\Http\Request;

class FacebookAuthorizationController extends Controller
{
    public function createOrUpdateFacebookDetails(Request $request)
    {
        $request->validate([
            'customer_shopify_id' => ['required'],
            'customer_facebook_id' => ['required'],
        ]);

        CustomerFacebookDetails::updateOrCreate(
            ['customer_shopify_id' => $request->customer_shopify_id],
            ['customer_facebook_id' => $request->customer_facebook_id]
        );

        return response()->json([
            'error' => false,
            'message' => 'Facebook details saved successfully',
        ]);
    }
}
