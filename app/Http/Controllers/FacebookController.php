<?php

namespace App\Http\Controllers;

use App\Actions\GetCustomerInfo;
use App\Clients\Shopify\Client;
use App\Models\CustomerFacebookDetails;
use Illuminate\Http\Request;

class FacebookController extends Controller
{
    public function createOrUpdateFacebookDetails(Request $request, Client $shopify)
    {
        $request->validate([
            'customer_shopify_id' => ['required'],
            'customer_facebook_id' => ['required'],
        ]);

        CustomerFacebookDetails::updateOrCreate(
            ['customer_shopify_id' => $request->customer_shopify_id],
            ['customer_facebook_id' => $request->customer_facebook_id]
        );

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
            'message' => 'Facebook details saved successfully',
        ]);
    }
}
