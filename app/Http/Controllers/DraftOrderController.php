<?php

namespace App\Http\Controllers;

use App\Actions\CreateDraftOrder;
use App\Actions\UpdateDraftOrder;
use App\Clients\Shopify\Client;
use App\Models\DraftOrder;
use Illuminate\Http\Request;

class DraftOrderController extends Controller
{
    public function index(string $customerId, Client $shopify)
    {
        $customerDraftOrder = DraftOrder::where('customer_shopify_id', $customerId)
            ->where('status', 'draft')
            ->first();

        $draftOrder = $shopify->getDraftOrder($customerDraftOrder->order_id);

        return response()->json([
            'errors' => false,
            'data' => [
                'draftOrder' => $draftOrder,
            ],
        ]);
    }

    public function create(Request $request, Client $shopify)
    {
        $request->validate([
            'customerId' => ['required'],
            'lineItems' => ['required', 'array'],
            'lineItems.*.variantId' => ['required'],
            'lineItems.*.qty' => ['required', 'numeric'],
        ]);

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

        if (! $customerDraftOrder) {
            $createDraftOrder = app(CreateDraftOrder::class);
            $result = $createDraftOrder->execute($request->all(), $lvlFound);
            if ($result) {
                return response()->json([
                    'error' => false,
                    'message' => 'Draft Order created successfully',
                ]);
            }
        } else {
            $updateDraftOrder = app(UpdateDraftOrder::class);
            $result = $updateDraftOrder->execute($request->all(), $lvlFound, $customerDraftOrder);

            if ($result) {
                return response()->json([
                    'error' => false,
                    'message' => 'Draft Order updated successfully',
                ]);
            }

        }

        return response()->json([
            'error' => true,
            'message' => 'Something went wrong',
        ]);

    }
}
