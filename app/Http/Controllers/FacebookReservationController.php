<?php

namespace App\Http\Controllers;

use Exception;
use App\Models\Customer;
use App\Models\DraftOrder;
use Illuminate\Http\Request;
use App\Clients\Shopify\Client;
use App\Actions\ManageDraftOrder;
use App\Exceptions\StockAvailabilityException;

class FacebookReservationController extends Controller
{
    public function __construct(private Client $shopify, private ManageDraftOrder $manageDraftOrder) {}

    public function reservedProductFromFacebook(Customer $facebookCustomer, Request $request)
    {
        $request->validate([
            'product_id' => ['required', 'int'],
        ]);

        try {
            $productGid = 'gid://shopify/Product/'.$request->product_id;
            \info('Reserving product from facebook', ['product_id' => $productGid]);
            $productDetails = $this->shopify->getProduct($productGid);
            $lineItems = [[
                'variantId' => $productDetails['variants']['nodes'][0]['id'],
                'qty' => 1,
                'name' => $productDetails['variants']['nodes'][0]['title'],
                'product_name' => $productDetails['title'],
                'add' => true,
            ]];
            $existingDraftOrder = DraftOrder::where('customer_shopify_id', $facebookCustomer->shopify_id)->where('status', 'draft')->latest()->first();

            $shopifyDraftOrder = $existingDraftOrder
                ? $this->shopify->getDraftOrder($existingDraftOrder->order_id)
                : null;

            $this->manageDraftOrder->execute($lineItems, $existingDraftOrder, $shopifyDraftOrder, $facebookCustomer);

            $message = 'The product has been reserved.';
            if (! $existingDraftOrder) {
                $message .= ' And your invoice has been started.';
            }

            return response()->json([
                'error' => false,
                'message' => $message,
                'image_url' => $productDetails['featuredImage']['url'],
            ]);
        } catch (Exception|StockAvailabilityException $e) {
            logger()->error($e->getMessage());
            if ($e instanceof StockAvailabilityException) {
                return response()->json($e->toResponse(), 200);
            }

            return response()->json([
                'status' => false,
                'error' => true,
                'message' => $e->getMessage(),
            ]);
        } catch (\Throwable $e) {
            logger()->error($e->getMessage());

            return response()->json([
                'status' => false,
                'error' => true,
                'message' => 'An error occurred while reserving the product.',
            ], 500);
        }
    }
}
