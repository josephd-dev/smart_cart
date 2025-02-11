<?php

namespace App\Clients\Shopify;

use Iterator;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\PendingRequest;

class Client
{
    private string $version = '2024-10';

    private PendingRequest $http;

    public function __construct()
    {
        $storeName = config('services.shopify.store_name');
        $accessToken = config('services.shopify.access_token');

        $baseUrl = "https://{$storeName}/admin/api/{$this->version}";

        $this->http = Http::withHeaders([
            'X-Shopify-Access-Token' => $accessToken,
        ])->acceptJson()
            ->beforeSending(function ($request) {
                \info('Shopify API Request', [
                    'method' => $request->method(),
                    'url' => $request->url(),
                    'timestamp' => now()->toDateTimeString(),
                ]);
            })
            ->retry(5, function ($exception, $request) {
                // Check if it's a rate limit error
                if ($exception instanceof \Illuminate\Http\Client\RequestException) {
                    $response = $exception->response;
                    $body = $response->json();

                    \info('Shopify API Rate Limit Hit', [
                        'attempt' => $request->retryCount(),
                        'status' => $response->status(),
                        'error' => $body['errors'] ?? null,
                        'url' => $request->url(),
                    ]);

                    if (
                        $response->status() === 429 ||
                        (isset($body['errors']) && str_contains($body['errors'], 'Exceeded 2 calls per second'))
                    ) {
                        return true;
                    }
                }
                return false;
            }, function ($exception, $request) {
                $delay = 1000 * pow(2, $request->retryCount() - 1);

                \info('Shopify API Retry Scheduled', [
                    'attempt' => $request->retryCount(),
                    'delay_ms' => $delay,
                    'url' => $request->url(),
                ]);

                return $delay;
            })
            ->throw()
            ->baseUrl($baseUrl);
    }

    public function storeInfo(): array
    {
        return $this->http->get('/shop.json')->json('shop');
    }

    public function getCustomerDetails(string $customerId): array
    {
        return $this->http->get("/customers/{$customerId}.json")->json('customer');
    }

    public function updateCustomer(string $customerId, array $payload): array
    {
        return $this->http->put("/customers/{$customerId}.json", $payload)->json('customer');
    }

    public function getProduct(int $productId): array
    {
        return $this->http->get("/products/{$productId}.json")->json('product');
    }

    public function getProductVariant(string $variantId): array
    {
        return $this->http->get("/variants/{$variantId}.json")->json('variant');
    }

    public function getMultipleProduct(string $productIds): array
    {
        return $this->http->get("/products.json?ids={$productIds}")->json('products');
    }

    public function getDraftOrder(string $orderId): ?array
    {
        $query = <<<'GRAPHQL'
        query getDraftOrder($id: ID!) {
            draftOrder(id: $id) {
                id
                note2
                email
                taxesIncluded
                currencyCode
                invoiceSentAt
                createdAt
                updatedAt
                taxExempt
                completedAt
                allowDiscountCodesInCheckout
                status
                lineItems(first: 99) {
                    edges {
                        node {
                            id
                            title
                            variant {
                                id
                                title
                                price
                                sku
                            }
                            vendor
                            quantity
                            requiresShipping
                            taxable
                            isGiftCard
                            grams
                            product {
                                id
                                handle
                            }
                            taxLines {
                                rate
                                price
                                title
                            }
                            appliedDiscount {
                                title
                                description
                                value
                                valueType
                                amountSet {
                                    shopMoney {
                                        amount
                                        currencyCode
                                    }
                                    presentmentMoney {
                                        amount
                                        currencyCode
                                    }
                                }
                            }
                            name
                            originalTotalSet {
                                shopMoney {
                                    amount
                                    currencyCode
                                }
                                presentmentMoney {
                                    amount
                                    currencyCode
                                }
                            }
                            discountedTotalSet {
                                shopMoney {
                                    amount
                                    currencyCode
                                }
                                presentmentMoney {
                                    amount
                                    currencyCode
                                }
                            }
                            customAttributes {
                                key
                                value
                            }
                        }
                    }
                }
                name
                reserveInventoryUntil
                shippingAddress {
                    address1
                    address2
                    city
                    company
                    country
                    countryCode
                    firstName
                    lastName
                    latitude
                    longitude
                    name
                    phone
                    province
                    provinceCode
                    zip
                }
                billingAddress {
                    address1
                    address2
                    city
                    company
                    country
                    countryCode
                    firstName
                    lastName
                    latitude
                    longitude
                    name
                    phone
                    province
                    provinceCode
                    zip
                }
                invoiceUrl
                appliedDiscount {
                    title
                    description
                    value
                    valueType
                }
                shippingLine {
                    id
                    title
                    price
                    isRemoved
                    originalPriceSet {
                        shopMoney {
                            amount
                            currencyCode
                        }
                        presentmentMoney {
                            amount
                            currencyCode
                        }
                    }
                    phone
                }
                taxLines {
                    rate
                    price
                    title
                    source
                    ratePercentage
                    channelLiable
                    priceSet {
                        shopMoney {
                            amount
                            currencyCode
                        }
                        presentmentMoney {
                            amount
                            currencyCode
                        }
                    }
                }
                tags
                totalPriceSet {
                    shopMoney {
                        amount
                        currencyCode
                    }
                    presentmentMoney {
                        amount
                        currencyCode
                    }
                }
                subtotalPriceSet {
                    shopMoney {
                        amount
                        currencyCode
                    }
                    presentmentMoney {
                        amount
                        currencyCode
                    }
                }
                totalTax
                paymentTerms {
                    id
                    dueInDays
                    overdue
                    paymentTermsName
                }
                customer {
                    id
                    email
                    firstName
                    lastName
                    displayName
                    phone
                    tags
                    createdAt
                    updatedAt
                    state
                    amountSpent {
                        amount
                        currencyCode
                    }
                    lastOrder {
                        id
                        name
                    }
                    note
                    verifiedEmail
                    multipassIdentifier
                    taxExempt
                    phone
                    taxExemptions
                    emailMarketingConsent {
                        marketingState
                        marketingOptInLevel
                        consentUpdatedAt
                    }
                    smsMarketingConsent {
                        consentCollectedFrom
                        consentUpdatedAt
                        marketingOptInLevel
                        marketingState
                    }
                    defaultAddress {
                        id
                        name
                        address1
                        address2
                        city
                        company
                        country
                        countryCode
                        firstName
                        lastName
                        phone
                        province
                        provinceCode
                        zip
                        formatted
                        latitude
                        longitude
                    }
                }
            }
        }
        GRAPHQL;

        $variables = [
            'id' => $orderId,
        ];

        return $this->http->post('/graphql.json', compact('query', 'variables'))->json('data.draftOrder');
    }

    public function customerCount(): int
    {
        return $this->http->get('/customers/count.json')->json('count');
    }

    public function getCustomerIdsWithFacebookNames(): Iterator
    {
        $afterCursor = '';
        do {
            $query = "{
                customers(first: 250 {$afterCursor}) {
                    nodes {
                        id
                        metafield(namespace:\"custom\" key:\"facebook_name\") {
                            value
                        }
                    }
                    pageInfo {
                        hasNextPage
                        endCursor
                    }
                }
            }";
            $res = $this->http->post('/graphql.json', ['query' => $query])->json('data.customers');

            $afterCursor = "after: \"{$res['pageInfo']['endCursor']}\"";
            foreach ($res['nodes'] as $customer) {
                yield ['id' => filter_var($customer['id'], FILTER_SANITIZE_NUMBER_INT), 'facebook_name' => $customer['metafield']['value'] ?? null];
            }
        } while ($res['pageInfo']['hasNextPage']);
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
                    userErrors {
                        field
                        message
                    }
                }
            }
        ';
        $variables = [
            'id' => $orderId,
            'input' => $draftOrder,
        ];
        \info("updateDraftOrder variables", [$variables]);
        $response = $this->http->post('/graphql.json', \compact('query', 'variables'))->json();
        \info("updateDraftOrder response", [$response]);
        return $response;
    }

    public function deleteDraftOrder(string $orderId): array
    {
        $query = '
          mutation draftOrderDelete($input: DraftOrderDeleteInput!) {
                draftOrderDelete(input: $input) {
                    deletedId
                    userErrors{
                        field
                        message
                    }
                }
            }
        ';
        $variables = [
            'input' => ['id' => $orderId],
        ];

        return $this->http->post('/graphql.json', \compact('query', 'variables'))->json();
    }

    public function webhookSubscriptions(int $count = 10): array
    {
        $query = <<<Query
        {
            webhookSubscriptions (first:{$count}) {
                edges {
                    node {
                        id
                        topic
                        endpoint {
                            __typename
                            ... on WebhookHttpEndpoint {
                              callbackUrl
                            }
                        }
                    }
                }
            }
          }
        Query;

        $webhookSubscriptions = $this->http->post('/graphql.json', \compact('query'))->json('data.webhookSubscriptions.edges');

        return \array_map(function ($webhook) {
            return [
                'id' => $webhook['node']['id'],
                'topic' => $webhook['node']['topic'],
                'callbackUrl' => $webhook['node']['endpoint']['callbackUrl'],
            ];
        }, $webhookSubscriptions);
    }

    public function createWebhookSubscription(string $topic, string $callbackUrl): string
    {
        $query = '
        mutation webhookSubscriptionCreate($topic: WebhookSubscriptionTopic!, $webhookSubscription: WebhookSubscriptionInput!) {
            webhookSubscriptionCreate(topic: $topic, webhookSubscription: $webhookSubscription) {
                userErrors {
                    field
                    message
                }
                webhookSubscription {
                    id
                    topic
                    format
                    endpoint {
                        __typename
                        ... on WebhookHttpEndpoint {
                            callbackUrl
                        }
                    }
                }
            }
        }
        ';
        $variables = [
            'topic' => $topic,
            'webhookSubscription' => [
                'callbackUrl' => $callbackUrl,
                'format' => 'JSON',
            ],
        ];

        return $this->http->post('/graphql.json', \compact('query', 'variables'))->json('data.webhookSubscriptionCreate.webhookSubscription.id');
    }

    public function getCustomerMetafields(int $customerId, array $params = []): array
    {
        return $this->http->get("/customers/{$customerId}/metafields.json" . ($params ? '?' . \http_build_query($params) : ''))->json('metafields');
    }

    public function deleteSubscription(string $id): bool
    {
        $query = '
        mutation webhookSubscriptionDelete($id: ID!) {
            webhookSubscriptionDelete(id: $id) {
              userErrors {
                field
                message
              }
              deletedWebhookSubscriptionId
            }
          }
        ';
        $variables = \compact('id');

        return $this->http->post('/graphql.json', \compact('query', 'variables'))->json('data.webhookSubscriptionDelete.deletedWebhookSubscriptionId') == $id;
    }

    public function setMetaFields(array $metafields): array
    {
        $query = '
            mutation MetafieldsSet($metafields: [MetafieldsSetInput!]!) {
                metafieldsSet(metafields: $metafields) {
                    metafields {
                        key
                        namespace
                        value
                        createdAt
                        updatedAt
                    }
                    userErrors {
                        field
                        message
                        code
                    }
                }
            }
        ';
        $variables = [
            'metafields' => $metafields,
        ];

        return $this->http->post('/graphql.json', compact('query', 'variables'))->json();
    }

    public function deleteMetaFields(array $metafields): array
    {
        $query = '
            mutation MetafieldsDelete($metafields: [MetafieldIdentifierInput!]!) {
                metafieldsDelete(metafields: $metafields) {
                    deletedMetafields {
                        key
                        namespace
                        ownerId
                    }
                    userErrors {
                        field
                        message
                    }
                }
            }
        ';
        $variables = [
            'metafields' => $metafields,
        ];

        return $this->http->post('/graphql.json', compact('query', 'variables'))->json();
    }
}
