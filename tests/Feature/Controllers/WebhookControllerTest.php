<?php

namespace Tests\Feature\Controllers;

use Tests\TestCase;
use App\Models\DraftOrder;
use App\Models\ActivityLog;
use Shopify\Exception\InvalidWebhookException;
use Illuminate\Foundation\Testing\RefreshDatabase;

class WebhookControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_webhook_with_invalid_headers(): void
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

    public function test_order_updated_webhook(): void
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
            'tags' => 'reserve_cart',
            'line_items' => [
                [
                    'product_id' => fake()->randomNumber(9),
                    'variant_id' => fake()->randomNumber(9),
                    'title' => fake()->name,
                    'quantity' => fake()->randomNumber(3),
                ],
            ],
            'customer' => ['id' => fake()->randomNumber(9)],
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

        $this->assertDatabaseHas('activity_logs', [
            'performer' => 'customer',
            'verb' => 'order completed',
            'customer_id' => $payload['customer']['id'],
            'order_id' => $payload['admin_graphql_api_id'],
        ]);
    }

    public function test_order_cannot_create_duplicate_order_from_webhook(): void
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
            'status' => 'open',
            'tags' => 'reserve_cart',
            'line_items' => [
                [
                    'product_id' => fake()->randomNumber(9),
                    'variant_id' => fake()->randomNumber(9),
                    'title' => fake()->name,
                    'quantity' => fake()->randomNumber(3),
                ],
            ],
            'customer' => ['id' => fake()->randomNumber(9)],
        ];

        $headers = [
            'X-Shopify-Topic' => 'DRAFT_ORDERS_CREATE',
            'X-Shopify-Shop-Domain' => fake()->domainName(),
            'X-Shopify-Hmac-Sha256' => base64_encode(hash_hmac('sha256', \json_encode($payload), \config('services.shopify.secret'), true)),
        ];

        $this->withHeaders($headers)->postJson('/api/webhooks', $payload);

        $draftOrderCount = DraftOrder::where('order_id', $draftOrderId)->count();
        $this->assertEquals(1, $draftOrderCount);
    }

    public function test_order_create_by_admin(): void
    {
        $draftOrderId = 'gid://shopify/DraftOrder/946023268509';

        $payload = [
            'id' => fake()->randomNumber(9),
            'admin_graphql_api_id' => $draftOrderId,
            'status' => 'open',
            'tags' => 'reserve_cart',
            'line_items' => [
                [
                    'product_id' => fake()->randomNumber(9),
                    'variant_id' => fake()->randomNumber(9),
                    'title' => fake()->name,
                    'quantity' => fake()->randomNumber(3),
                ],
            ],
            'customer' => ['id' => fake()->randomNumber(9),
                'first_name' => fake()->name(),
                'last_name' => fake()->name(),
                'tags' => 'lvl4'],
        ];

        $headers = [
            'X-Shopify-Topic' => 'DRAFT_ORDERS_CREATE',
            'X-Shopify-Shop-Domain' => fake()->domainName(),
            'X-Shopify-Hmac-Sha256' => base64_encode(hash_hmac('sha256', \json_encode($payload), \config('services.shopify.secret'), true)),
        ];

        $this->withHeaders($headers)->postJson('/api/webhooks', $payload);

        $this->assertDatabaseHas('draft_orders', [
            'order_id' => $draftOrderId,
        ]);
    }

    public function test_order_not_create_without_smart_cart_tag_by_admin(): void
    {
        $draftOrderId = 'gid://shopify/DraftOrder/946023268509';

        $payload = [
            'id' => fake()->randomNumber(9),
            'admin_graphql_api_id' => $draftOrderId,
            'status' => 'open',
            'tags' => '',
            'line_items' => [
                [
                    'product_id' => fake()->randomNumber(9),
                    'variant_id' => fake()->randomNumber(9),
                    'title' => fake()->name,
                    'quantity' => fake()->randomNumber(3),
                ],
            ],
            'customer' => ['id' => fake()->randomNumber(9),
                'first_name' => fake()->name(),
                'last_name' => fake()->name(),
                'tags' => 'lvl4'],
        ];

        $headers = [
            'X-Shopify-Topic' => 'DRAFT_ORDERS_CREATE',
            'X-Shopify-Shop-Domain' => fake()->domainName(),
            'X-Shopify-Hmac-Sha256' => base64_encode(hash_hmac('sha256', \json_encode($payload), \config('services.shopify.secret'), true)),
        ];

        $this->withHeaders($headers)->postJson('/api/webhooks', $payload);

        $this->assertDatabaseMissing('draft_orders', [
            'order_id' => $draftOrderId,
        ]);
    }

    public function test_order_updated_by_customer_webhook(): void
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
            'status' => 'open',
            'tags' => '',
            'line_items' => [
                [
                    'product_id' => fake()->randomNumber(9),
                    'variant_id' => fake()->randomNumber(9),
                    'title' => fake()->name,
                    'quantity' => fake()->randomNumber(3),
                ],
            ],
            'customer' => ['id' => fake()->randomNumber(9)],
        ];

        $activity = ActivityLog::factory([
            'performer' => 'customer',
            'verb' => 'update',
            'customer_id' => $payload['customer']['id'],
            'order_id' => $payload['admin_graphql_api_id'],
        ])->create();

        $headers = [
            'X-Shopify-Topic' => 'DRAFT_ORDERS_UPDATE',
            'X-Shopify-Shop-Domain' => fake()->domainName(),
            'X-Shopify-Hmac-Sha256' => base64_encode(hash_hmac('sha256', \json_encode($payload), \config('services.shopify.secret'), true)),
        ];

        $this->withHeaders($headers)->postJson('/api/webhooks', $payload);

        $this->assertDatabaseMissing('activity_logs', [
            'performer' => 'admin',
            'verb' => 'update',
            'customer_id' => $payload['customer']['id'],
            'order_id' => $payload['admin_graphql_api_id'],
        ]);
    }

    public function test_order_updated_by_admin_webhook(): void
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
            'status' => 'open',
            'tags' => 'reserve_cart',
            'line_items' => [
                [
                    'product_id' => fake()->randomNumber(9),
                    'variant_id' => fake()->randomNumber(9),
                    'title' => fake()->name,
                    'quantity' => fake()->randomNumber(3),
                ],
            ],
            'customer' => ['id' => fake()->randomNumber(9)],
        ];

        $headers = [
            'X-Shopify-Topic' => 'DRAFT_ORDERS_UPDATE',
            'X-Shopify-Shop-Domain' => fake()->domainName(),
            'X-Shopify-Hmac-Sha256' => base64_encode(hash_hmac('sha256', \json_encode($payload), \config('services.shopify.secret'), true)),
        ];

        $this->withHeaders($headers)->postJson('/api/webhooks', $payload);

        $this->assertDatabaseHas('activity_logs', [
            'performer' => 'admin',
            'verb' => 'update',
            'customer_id' => $payload['customer']['id'],
            'order_id' => $payload['admin_graphql_api_id'],
        ]);
    }

    public function test_order_cannot_updated_as_smart_cart_tag_not_webhook(): void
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
            'status' => 'open',
            'tags' => '',
            'line_items' => [
                [
                    'product_id' => fake()->randomNumber(9),
                    'variant_id' => fake()->randomNumber(9),
                    'title' => fake()->name,
                    'quantity' => fake()->randomNumber(3),
                ],
            ],
            'customer' => ['id' => fake()->randomNumber(9)],
        ];

        $headers = [
            'X-Shopify-Topic' => 'DRAFT_ORDERS_UPDATE',
            'X-Shopify-Shop-Domain' => fake()->domainName(),
            'X-Shopify-Hmac-Sha256' => base64_encode(hash_hmac('sha256', \json_encode($payload), \config('services.shopify.secret'), true)),
        ];

        $this->withHeaders($headers)->postJson('/api/webhooks', $payload);

        $this->assertDatabaseMissing('draft_orders', [
            'order_id' => $draftOrderId,
        ]);
    }

    public function test_order_delete_webhook(): void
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

    public function test_order_delete_by_app_webhook(): void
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

        $activity = ActivityLog::factory([
            'performer' => 'app',
            'verb' => 'delete',
            'customer_id' => $customerId,
            'order_id' => $draftOrderId,
        ])->create();

        $headers = [
            'X-Shopify-Topic' => 'DRAFT_ORDERS_DELETE',
            'X-Shopify-Shop-Domain' => fake()->domainName(),
            'X-Shopify-Hmac-Sha256' => base64_encode(hash_hmac('sha256', \json_encode($payload), \config('services.shopify.secret'), true)),
        ];

        $this->withHeaders($headers)->postJson('/api/webhooks', $payload);

        $this->assertDatabaseMissing('draft_orders', [
            'order_id' => $draftOrderId,
        ]);

        $this->assertDatabaseMissing('activity_logs', [
            'performer' => 'admin',
            'verb' => 'delete',
            'customer_id' => $customerId,
            'order_id' => $draftOrderId,
        ]);
    }

    public function test_order_delete_by_admin_webhook(): void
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

        $this->assertDatabaseHas('activity_logs', [
            'performer' => 'admin',
            'verb' => 'delete',
            'customer_id' => $customerId,
            'order_id' => $draftOrderId,
        ]);
    }
}
