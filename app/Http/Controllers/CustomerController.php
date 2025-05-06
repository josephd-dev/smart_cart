<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use App\Clients\Shopify\Client;
use App\Actions\CreateFacebookCustomer;

class CustomerController extends Controller
{
    public function __construct(protected Client $shopify, protected CreateFacebookCustomer $createFacebookCustomer) {}

    public function show(Request $request)
    {
        $request->validate([
            'shopify_id' => ['nullable', 'int'],
            'id' => ['nullable', 'int'],
            'name' => ['nullable', 'string'],
        ]);
        $facebookCustomer = Customer::query()
            ->when($request->filled('shopify_id'), function ($query) use ($request) {
                $shopifyGid = 'gid://shopify/Customer/'.$request->input('shopify_id');

                return $query->where('shopify_id', $shopifyGid);
            })
            ->when($request->filled('id'), function ($query) use ($request) {
                return $query->where('id', $request->input('id'));
            })
            ->when($request->filled('name'), function ($query) use ($request) {
                return $query->where('facebook_name', $request->input('name'));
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
            'data' => $facebookCustomer->only(['id', 'facebook_name', 'shopify_id']),
        ]);
    }

    public function store(Request $request)
    {
        $facebookAccountAttrs = $request->validate([
            'name' => ['string', 'required'],
            'shopify_id' => ['int', 'required'],
        ]);

        $facebookCustomerDetails = [
            'facebook_name' => $facebookAccountAttrs['name'],
            'shopify_id' => 'gid://shopify/Customer/'.$facebookAccountAttrs['shopify_id'],
        ];
        $facebookCustomer = $this->createFacebookCustomer->execute($facebookCustomerDetails);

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

        $customerGid = 'gid://shopify/Customer/'.$facebookAccountAttrs['shopify_id'];
        $metafields = [
            [
                'key' => 'facebook_name',
                'namespace' => 'custom',
                'ownerId' => "gid://shopify/Customer/{$facebookAccountAttrs['shopify_id']}",
            ],
        ];
        $this->shopify->deleteMetaFields($metafields);
        Customer::where('shopify_id', $customerGid)->delete();

        return response()->json([
            'error' => false,
            'data' => null,
            'message' => 'Facebook account removed successfully',
        ]);
    }
}
