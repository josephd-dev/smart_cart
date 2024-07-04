<?php

namespace App\Clients\Shopify;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class Client
{
    private string $version = '2024-04';

    private PendingRequest $http;

    public function __construct(string $storeName, string $accessToken)
    {
        $baseUrl = "https://{$storeName}/admin/api/{$this->version}";

        $this->http = Http::withHeaders([
            'X-Shopify-Access-Token' => $accessToken,
        ])->acceptJson()->retry(3, 30)->throw()->baseUrl($baseUrl);
    }

    public function storeInfo(): array
    {
        return $this->http->get('/shop.json')->json('shop');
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
}
