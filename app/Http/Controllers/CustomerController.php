<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Clients\Shopify\Client;
use App\Models\FacebookCustomer;
use App\Actions\CreateFacebookCustomer;

class CustomerController extends Controller
{
    public function __construct(protected Client $shopify) {}

    public function show(Request $request)
    {
        $request->validate([
            'shopify_id' => ['nullable', 'int'],
            'id' => ['nullable', 'int'],
            'name' => ['nullable', 'string'],
        ]);
        $facebookCustomer = FacebookCustomer::query()
            ->when($request->input('shopify_id'), function ($query, $shopifyId) {
                return $query->where('shopify_id', $shopifyId);
            })
            ->when($request->input('id'), function ($query, $id) {
                return $query->where('id', $id);
            })
            ->when($request->input('name'), function ($query, $name) {
                return $query->where('name', $name);
            })
            ->first();
        if (! $facebookCustomer) {
            return response()->json([
                'error' => true,
                'message' => 'Facebook account not found',
            ]);
        }

        return response()->json([
            'error' => false,
            'data' => $facebookCustomer->only(['id', 'name', 'shopify_id']),
        ]);
    }

    public function store(Request $request, CreateFacebookCustomer $createFacebookCustomer)
    {
        $facebookAccountAttrs = $request->validate([
            'name' => ['string', 'required'],
            'shopify_id' => ['int', 'required'],
        ]);

        $facebookCustomer = $createFacebookCustomer->execute($facebookAccountAttrs);

        return response()->json([
            'error' => false,
            'data' => $facebookCustomer->only(['name', 'shopify_id']),
            'message' => 'Facebook account details saved successfully',
        ]);
    }

    public function destroy(Request $request)
    {
        $facebookAccountAttrs = $request->validate([
            'shopify_id' => ['int', 'required'],
        ]);

        $metafields = [
            [
                'key' => 'facebook_name',
                'namespace' => 'custom',
                'ownerId' => "gid://shopify/Customer/{$facebookAccountAttrs['shopify_id']}",
            ],
        ];
        $this->shopify->deleteMetaFields($metafields);
        FacebookCustomer::where('shopify_id', $facebookAccountAttrs['shopify_id'])->delete();

        return response()->json([
            'error' => false,
            'data' => null,
            'message' => 'Facebook account removed successfully',
        ]);
    }
}
