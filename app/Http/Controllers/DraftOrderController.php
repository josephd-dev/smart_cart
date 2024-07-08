<?php

namespace App\Http\Controllers;

use App\Actions\CreateOrUpdateDraftOrder;
use App\Clients\Shopify\Client;
use Illuminate\Http\Request;

class DraftOrderController extends Controller
{
    public function create(Request $request, CreateOrUpdateDraftOrder $createOrUpdateDraftOrder, Client $shopify)
    {
        $request->validate([
            'customerId' => ['required'],
            'lineItems' => ['required', 'array'],
            'lineItems.*.variantId' => ['required'],
            'lineItems.*.qty' => ['required', 'numeric'],
        ]);

        $customerDetails = $shopify->getCustomerDetails($request->customerId);
        dd($customerDetails);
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

        $createOrUpdateDraftOrder->execute($request->all(), $lvlFound);
    }
}
