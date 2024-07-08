<?php

namespace App\Clients\Shopify;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class Client
{
    private string $version = '2024-04';

    private PendingRequest $http;

    public function __construct()
    {
        $storeName = config('services.shopify.store_name');
        $accessToken = config('services.shopify.access_token');

        $baseUrl = "https://{$storeName}/admin/api/{$this->version}";

        $this->http = Http::withHeaders([
            'X-Shopify-Access-Token' => $accessToken,
        ])->acceptJson()->retry(3, 30)->throw()->baseUrl($baseUrl);
    }

    public function storeInfo(): array
    {
        return $this->http->get('/shop.json')->json('shop');
    }

    public function getCustomerDetails(string $customerId): array
    {
        return $this->http->get("/customers/{$customerId}.json")->json('customer');
    }

    public function getDraftOrder(string $orderGid): array
    {
        $orderId = substr($orderGid, strrpos($orderGid, '/') + 1);

        return $this->http->get("/draft_orders/{$orderId}.json")->json('draft_order');
    }

    public function createDraftOrder(array $draftOrder): array
    {
        $query = '
            mutation draftOrderCreate($input: DraftOrderInput!) {
                draftOrderCreate(input: $input) {
                    draftOrder {
                        id
                    }
                    userErrors {
                        field
                        message
                    }
                }
            }
        ';
        $variables = [
            'input' => $draftOrder,
        ];

        return $this->http->post('/graphql.json', \compact('query', 'variables'))->json();
    }

    public function updateDraftOrder(string $orderId, array $draftOrder): array
    {
        $query = '
           mutation draftOrderUpdate($id: ID!, $input: DraftOrderInput!) {
                draftOrderUpdate(id: $id, input: $input) {
                    draftOrder {
                        id
                    }
                }
            }
        ';
        $variables = [
            'id' => $orderId,
            'input' => $draftOrder,
        ];

        return $this->http->post('/graphql.json', \compact('query', 'variables'))->json();
    }
}
