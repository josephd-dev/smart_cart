<?php

namespace Tests\Feature\Controllers;

use App\Models\DraftOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Shopify\Exception\InvalidWebhookException;
use Tests\TestCase;

class WebhookControllerTest extends TestCase
{
    use RefreshDatabase;

    public function testWebhookWithInvalidHeaders(): void
    {
        $this->withoutExceptionHandling();
        $payload = [

            'address1' => '1 Infinite Loop',
            'address2' => 'Suite 100',
            'checkout_api_supported' => true,
            'city' => 'Cupertino',
            'country' => 'US',
            'country_code' => 'US',
            'country_name' => 'United States',
            'county_taxes' => null,
        ];
        $headers = [
            'X-Shopify-Topic' => 'APP_UNINSTALLED',
            'X-Shopify-Hmac-Sha256' => base64_encode(hash_hmac('sha256', \json_encode($payload), \config('services.shopify.secret'), true)),
        ];
        $this->expectException(InvalidWebhookException::class);

        $this->withHeaders($headers)->postJson('/api/webhooks', $payload);
    }

    public function testOrderCreateWebhook(): void
    {
        $draftOrderId = 'gid://shopify/DraftOrder/946023268509';
        $customerId = '7031024844957';

        DraftOrder::factory([
            'order_id' => $draftOrderId,
            'customer_shopify_id' => $customerId,
            'status' => 'draft',
        ])->create();

        $payload = [
            'id' => fake()->randomNumber(9),
            'admin_graphql_api_id' => 'gid://shopify/DraftOrder/'.fake()->randomNumber(3),
            'line_items' => [
                [
                    'product_id' => fake()->randomNumber(9),
                    'variant_id' => fake()->randomNumber(9),
                    'title' => fake()->name,
                    'quantity' => fake()->randomNumber(3),
                ],
            ],
        ];

        $headers = [
            'X-Shopify-Topic' => 'DRAFT_ORDERS_CREATE',
            'X-Shopify-Shop-Domain' => fake()->domainName(),
            'X-Shopify-Hmac-Sha256' => base64_encode(hash_hmac('sha256', \json_encode($payload), \config('services.shopify.secret'), true)),
        ];

        $this->withHeaders($headers)->postJson('/api/webhooks', $payload);

    }

    public function testOrderUpdatedWebhook(): void
    {
        $draftOrderId = 'gid://shopify/DraftOrder/946023268509';
        $customerId = '7031024844957';

        DraftOrder::factory([
            'order_id' => $draftOrderId,
            'customer_shopify_id' => $customerId,
            'status' => 'draft',
        ])->create();

        $payload = [
            'id' => fake()->randomNumber(9),
            'admin_graphql_api_id' => $draftOrderId,
            'status' => 'completed',
            'line_items' => [
                [
                    'product_id' => fake()->randomNumber(9),
                    'variant_id' => fake()->randomNumber(9),
                    'title' => fake()->name,
                    'quantity' => fake()->randomNumber(3),
                ],
            ],
        ];

        $headers = [
            'X-Shopify-Topic' => 'DRAFT_ORDERS_UPDATE',
            'X-Shopify-Shop-Domain' => fake()->domainName(),
            'X-Shopify-Hmac-Sha256' => base64_encode(hash_hmac('sha256', \json_encode($payload), \config('services.shopify.secret'), true)),
        ];

        $this->withHeaders($headers)->postJson('/api/webhooks', $payload);

        $this->assertDatabaseHas('draft_orders', [
            'order_id' => $draftOrderId,
            'status' => 'completed',
        ]);
    }

    public function testOrderDeleteWebhook(): void
    {
        $draftOrderId = 'gid://shopify/DraftOrder/946023268509';
        $customerId = '7031024844957';

        DraftOrder::factory([
            'order_id' => $draftOrderId,
            'customer_shopify_id' => $customerId,
            'status' => 'draft',
        ])->create();

        $payload = [
            'id' => '946023268509',
        ];

        $headers = [
            'X-Shopify-Topic' => 'DRAFT_ORDERS_DELETE',
            'X-Shopify-Shop-Domain' => fake()->domainName(),
            'X-Shopify-Hmac-Sha256' => base64_encode(hash_hmac('sha256', \json_encode($payload), \config('services.shopify.secret'), true)),
        ];

        $this->withHeaders($headers)->postJson('/api/webhooks', $payload);

        $this->assertDatabaseMissing('draft_orders', [
            'order_id' => $draftOrderId,
        ]);
    }
}
