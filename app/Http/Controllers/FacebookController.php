<?php

namespace App\Http\Controllers;

use App\Clients\Shopify\Client;
use App\Models\FacebookCustomer;
use Illuminate\Http\Request;

class FacebookController extends Controller
{
    public function __construct(protected Client $shopify) {}

    public function show(FacebookCustomer $facebookCustomer)
    {
        return response()->json([
            'error' => false,
            'data' => $facebookCustomer->only(['name', 'shopify_id']),
        ]);
    }

    public function store(Request $request)
    {
        $facebookAccountAttrs = $request->validate([
            'name' => ['string', 'required'],
            'shopify_id' => ['int', 'required'],
        ]);

        $facebookCustomer = FacebookCustomer::updateOrCreate(['shopify_id' => $facebookAccountAttrs['shopify_id']], $facebookAccountAttrs);
        $this->createCustomerMetafields($facebookAccountAttrs);

        return response()->json([
            'error' => false,
            'data' => $facebookCustomer->only(['name', 'shopify_id']),
            'message' => 'Facebook account details saved successfully',
        ]);
    }

    public function authorizeWithNameAutomatically(Request $request)
    {
        $facebookAccountAttrs = $request->validate([
            'name' => ['string', 'required'],
            'shopify_id' => ['int', 'required'],
        ]);

        $facebookCustomer = FacebookCustomer::updateOrCreate(['shopify_id' => $facebookAccountAttrs['shopify_id']], $facebookAccountAttrs);

        return response()->json([
            'error' => false,
            'data' => $facebookCustomer->only(['name', 'shopify_id']),
            'message' => 'Facebook account details saved successfully',
        ]);
    }

    public function checkUserIsFacebookAuthorized(string $name)
    {
        $exists = FacebookCustomer::where('name', $name)->exists();
        if ($exists) {
            return response()->json([
                'error' => false,
                'data' => ['authorized' => true],
            ]);
        }

        return response()->json([
            'error' => true,
            'data' => ['authorized' => false],
        ]);
    }

    protected function createCustomerMetafields(array $customerAttrs): array
    {
        $metafields = [
            [
                'key' => 'custom',
                'namespace' => 'facebook_name',
                'ownerId' => "gid://shopify/Customer/{$customerAttrs['shopify_id']}",
                'type' => 'single_line_text_field',
                'value' => $customerAttrs['name'],
            ],
        ];

        $this->shopify->setMetaFields($metafields);

        return $metafields;
    }
}
