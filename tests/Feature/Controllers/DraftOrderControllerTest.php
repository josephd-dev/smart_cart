<?php

namespace Tests\Feature\Controllers;

use App\Models\DraftOrder;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DraftOrderControllerTest extends TestCase
{
    use RefreshDatabase;

    public function testCreateDraftOrder()
    {
        $draftOrderId = 'gid://shopify/DraftOrder/'.fake()->randomNumber(9);
        $customerId = fake()->randomNumber(9);

        Http::fake([
            '*/customers/*.json' => Http::response(['customer' => ['id' => $customerId, 'tags' => 'lvl4, tag1, tear1']]),
            '*/graphql.json' => Http::response(['data' => [
                'draftOrderCreate' => ['draftOrder' => ['id' => $draftOrderId]],
            ]]),
        ]);

        Setting::factory()->create();
        $payload = [
            'customerId' => $customerId,
            'lineItems' => [
                [
                    'variantId' => fake()->randomNumber(9),
                    'qty' => fake()->numberBetween(1, 5),
                ],
                [
                    'variantId' => fake()->randomNumber(9),
                    'qty' => fake()->numberBetween(1, 5),
                ],
            ],
        ];

        $this->post('api/create-draft-order', $payload);

        $this->assertDatabaseHas('draft_orders', [
            'order_id' => $draftOrderId,
            'customer_shopify_id' => $payload['customerId'],
            'status' => 'draft',
        ]);
    }

    public function testUpdateDraftOrder()
    {
        $draftOrderId = 'gid://shopify/DraftOrder/945730748573';
        $customerId = '7031024844957';

        Http::fake([
            '*/customers/*.json' => Http::response(['customer' => ['id' => $customerId, 'tags' => 'lvl4, tag1, tear1']]),
            '*/graphql.json' => Http::response(['data' => [
                'draftOrderCreate' => ['draftOrder' => ['id' => $draftOrderId]],
            ]]),
        ]);

        $setting = Setting::factory()->create();
        $draftOrder = DraftOrder::factory([
            'order_id' => $draftOrderId,
            'customer_shopify_id' => $customerId,
            'status' => 'draft',
        ])->create();

        $payload = [
            // 'customerId' => fake()->randomNumber(9),
            'customerId' => '7031024844957',
            'lineItems' => [
                [
                    'variantId' => '44291365208221',
                    'qty' => fake()->numberBetween(1, 5),
                ],
                [
                    'variantId' => '44091187757213',
                    'qty' => fake()->numberBetween(1, 5),
                ],
            ],
        ];

        $response = $this->post('api/create-draft-order', $payload);

        $this->assertDatabaseHas('draft_orders', [
            'order_id' => $draftOrderId,
            'customer_shopify_id' => $payload['customerId'],
            'status' => 'draft',
        ]);
    }
}
