<?php

namespace Tests\Feature\Controllers;

use App\Models\CustomerFacebookDetails;
use App\Models\DraftOrder;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Fake\Shopify;
use Tests\TestCase;

class DraftOrderControllerTest extends TestCase
{
    use RefreshDatabase;

    public function testGetDraftOrder()
    {
        $draftOrderId = 'gid://shopify/DraftOrder/946023268509';
        $customerId = '7031024844957';
        $productId = '7987720716445';

        Http::fake([
            '*/draft_orders/*.json' => Http::response(['draft_order' => Shopify::draftOrder($productId),
                '*products.json?ids=*' => Http::response(['products' => [
                    [
                        'id' => $productId,
                        'title' => 'Brown Throw Pillows',
                        'variants' => [
                            [
                                'id' => 44291365208221,
                                'title' => 'Standard',
                                'price' => '20.54',
                            ],
                        ],
                        'image' => [
                            'src' => fake()->url(),
                        ],
                    ],
                ],
                ]),
            ]),
        ]);

        Setting::factory()->create();
        DraftOrder::factory([
            'order_id' => $draftOrderId,
            'customer_shopify_id' => $customerId,
            'status' => 'draft',
        ])->create();

        $response = $this->get("api/get-draft-order/{$customerId}");

        $this->assertArrayHasKey('id', $response->json('data.draftOrder'));
        $this->assertArrayHasKey('line_items', $response->json('data.draftOrder'));
    }

    public function testCreateDraftOrder()
    {
        $draftOrderId = 'gid://shopify/DraftOrder/'.fake()->randomNumber(9);
        $customerId = fake()->randomNumber(9);
        $productId = fake()->randomNumber(9);

        Http::fake([
            '*/customers/*.json' => Http::response(['customer' => ['id' => $customerId, 'first_name' => fake()->name, 'last_name' => fake()->name, 'tags' => 'lvl4, tag1, tear1']]),
            '*/variants/*.json' => Http::response(['variant' => ['id' => fake()->randomNumber(9), 'inventory_quantity' => fake()->numberBetween(10, 15)]]),
            '*/draft_orders/*.json' => Http::response(['draft_order' => Shopify::draftOrder($productId)]),
            '*graphql.json' => Http::sequence()
                ->push(['data' => ['draftOrderCreate' => ['draftOrder' => ['id' => $draftOrderId]]]], 200),
        ]);

        Setting::factory()->create();
        $payload = [
            'customerId' => $customerId,
            'lineItems' => [
                [
                    'variantId' => fake()->randomNumber(9),
                    'qty' => fake()->numberBetween(1, 5),
                    'name' => fake()->name(),
                ],
                [
                    'variantId' => fake()->randomNumber(9),
                    'qty' => fake()->numberBetween(1, 5),
                    'name' => fake()->name(),

                ],
            ],
        ];

        $result = $this->post('api/create-draft-order', $payload);

        $this->assertDatabaseHas('draft_orders', [
            'order_id' => $draftOrderId,
            'customer_shopify_id' => $payload['customerId'],
            'status' => 'draft',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'performer' => 'customer',
            'verb' => 'add',
            'customer_id' => $payload['customerId'],
            'order_id' => $draftOrderId,
        ]);
    }

    public function testReservedProductFromFacebook()
    {
        $draftOrderId = 'gid://shopify/DraftOrder/'.fake()->randomNumber(9);
        $customerId = fake()->randomNumber(9);
        $productId = fake()->randomNumber(9);

        Http::fake([
            '*/products/*.json' => Http::response(['product' => ['id' => $productId, 'variants' => [['id' => fake()->randomNumber(9), 'title' => 'default variant']]]]),
            '*/customers/*.json' => Http::response(['customer' => ['id' => $customerId, 'first_name' => fake()->name, 'last_name' => fake()->name, 'tags' => 'lvl4, tag1, tear1']]),
            '*/variants/*.json' => Http::response(['variant' => ['id' => fake()->randomNumber(9), 'inventory_quantity' => fake()->numberBetween(10, 15)]]),
            '*/draft_orders/*.json' => Http::response(['draft_order' => Shopify::draftOrder($productId)]),
            '*graphql.json' => Http::sequence()
                ->push(['data' => ['draftOrderCreate' => ['draftOrder' => ['id' => $draftOrderId]]]], 200),
        ]);

        $customerFacebookDetails = CustomerFacebookDetails::factory([
            'customer_shopify_id' => $customerId,
            'customer_facebook_id' => fake()->randomNumber(9),
        ])->create();
        Setting::factory()->create();

        $payload = [
            'facebook_user_id' => $customerFacebookDetails->customer_facebook_id,
            'product_shopify_id' => '7900782821533',
        ];

        $response = $this->post('api/reserved-products-from-facebook', $payload);

        $this->assertDatabaseHas('draft_orders', [
            'order_id' => $draftOrderId,
            'customer_shopify_id' => $customerId,
            'status' => 'draft',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'performer' => 'customer',
            'verb' => 'add',
            'customer_id' => $customerId,
            'order_id' => $draftOrderId,
        ]);
    }

    public function testReservedProductFromFacebookForAlreadyCreateDraftOrder()
    {
        $draftOrderId = 'gid://shopify/DraftOrder/'.fake()->randomNumber(9);
        $customerId = fake()->randomNumber(9);
        $productId = fake()->randomNumber(9);

        Http::fake([
            '*/products/*.json' => Http::response(['product' => ['id' => $productId, 'variants' => [['id' => fake()->randomNumber(9), 'title' => 'default variant']]]]),
            '*/customers/*.json' => Http::response(['customer' => ['id' => $customerId, 'first_name' => fake()->name, 'last_name' => fake()->name, 'tags' => 'lvl4, tag1, tear1']]),
            '*/variants/*.json' => Http::response(['variant' => ['id' => fake()->randomNumber(9), 'inventory_quantity' => fake()->numberBetween(10, 15)]]),
            '*/draft_orders/*.json' => Http::response(['draft_order' => Shopify::draftOrder($productId)]),
            '*graphql.json' => Http::sequence()
                ->push(['data' => ['draftOrderCreate' => ['draftOrder' => ['id' => $draftOrderId]]]], 200),
        ]);

        $customerFacebookDetails = CustomerFacebookDetails::factory([
            'customer_shopify_id' => $customerId,
            'customer_facebook_id' => fake()->randomNumber(9),
        ])->create();
        Setting::factory()->create();

        DraftOrder::factory([
            'order_id' => $draftOrderId,
            'customer_shopify_id' => $customerId,
            'status' => 'draft',
        ])->create();

        $payload = [
            'facebook_user_id' => $customerFacebookDetails->customer_facebook_id,
            'product_shopify_id' => '7900782821533',
        ];

        $response = $this->post('api/reserved-products-from-facebook', $payload);

        $this->assertFalse($response->json('error'));
        $this->assertDatabaseHas('activity_logs', [
            'performer' => 'customer',
            'verb' => 'update',
            'customer_id' => $customerId,
            'order_id' => $draftOrderId,
        ]);
    }

    public function testReturnErrorIfUseGreaterQtyFromAvailibilty()
    {
        $draftOrderId = 'gid://shopify/DraftOrder/'.fake()->randomNumber(9);
        $customerId = fake()->randomNumber(9);
        $productId = fake()->randomNumber(9);

        Http::fake([
            '*/customers/*.json' => Http::response(['customer' => ['id' => $customerId, 'first_name' => fake()->name, 'last_name' => fake()->name, 'tags' => 'lvl4, tag1, tear1']]),
            '*/variants/*.json' => Http::response(['variant' => ['id' => fake()->randomNumber(9), 'inventory_quantity' => fake()->numberBetween(10, 15), 'product_id' => fake()->randomNumber(9)]]),
            '*/products/*.json' => Http::response(['product' => ['id' => fake()->randomNumber(9), 'title' => fake()->name]]),
            '*/draft_orders/*.json' => Http::response(['draft_order' => Shopify::draftOrder($productId)]),
            '*graphql.json' => Http::sequence()
                ->push(['data' => ['draftOrderCreate' => ['draftOrder' => ['id' => $draftOrderId]]]], 200),
        ]);

        Setting::factory()->create();
        $payload = [
            'customerId' => $customerId,
            'lineItems' => [
                [
                    'variantId' => fake()->randomNumber(9),
                    'qty' => fake()->numberBetween(20, 25),
                    'name' => fake()->name(),
                ],
                [
                    'variantId' => fake()->randomNumber(9),
                    'qty' => fake()->numberBetween(1, 5),
                    'name' => fake()->name(),

                ],
            ],
        ];

        $response = $this->post('api/create-draft-order', $payload);

        $this->assertTrue($response->json('error'));
    }

    public function testUpdateDraftOrderOnly()
    {
        $draftOrderId = 'gid://shopify/DraftOrder/'.fake()->randomNumber(9);
        $customerId = fake()->randomNumber(9);
        $productId = fake()->randomNumber(9);

        Http::fake([
            '*/customers/*.json' => Http::response(['customer' => ['id' => $customerId, 'first_name' => fake()->name, 'last_name' => fake()->name, 'tags' => 'lvl4, tag1, tear1']]),
            '*/variants/*.json' => Http::response(['variant' => ['id' => fake()->randomNumber(9), 'inventory_quantity' => fake()->numberBetween(10, 15), 'product_id' => fake()->randomNumber(9)]]),
            '*/draft_orders/*.json' => Http::response(['draft_order' => Shopify::draftOrder($productId)]),
            '*/graphql.json' => Http::response(['data' => [
                'draftOrderUpdate' => ['draftOrder' => ['id' => $draftOrderId]],
            ]]),
        ]);

        $setting = Setting::factory()->create();
        $draftOrder = DraftOrder::factory([
            'order_id' => $draftOrderId,
            'customer_shopify_id' => $customerId,
            'status' => 'draft',
        ])->create();

        $payload = [
            'customerId' => $customerId,
            'lineItems' => [
                [
                    'variantId' => fake()->randomNumber(9),
                    'qty' => fake()->numberBetween(1, 5),
                    'name' => fake()->name(),
                    'applied_discount' => [
                        'description' => '',
                        'value' => 25,
                        'amount' => 7.50,
                        'value_type' => 'percentage',
                        'title' => 'Buy 2 Get 1 Free',
                    ],
                ],
                [
                    'variantId' => fake()->randomNumber(9),
                    'qty' => fake()->numberBetween(5, 10),
                    'name' => fake()->name(),
                    'applied_discount' => null,

                ],

            ],
        ];

        $response = $this->post('api/update-draft-order', $payload);

        $this->assertFalse($response->json('error'));
        $this->assertDatabaseHas('activity_logs', [
            'performer' => 'customer',
            'verb' => 'update',
            'customer_id' => $payload['customerId'],
            'order_id' => $draftOrderId,
        ]);
    }

    public function testUpdateDraftOrderWithEmptyLineItems()
    {
        $draftOrderId = 'gid://shopify/DraftOrder/'.fake()->randomNumber(9);
        $customerId = fake()->randomNumber(9);
        $productId = fake()->randomNumber(9);

        Http::fake([
            '*/draft_orders/*.json' => Http::response(['draft_order' => Shopify::draftOrder($productId)]),
            '*/variants/*.json' => Http::response(['variant' => ['id' => fake()->randomNumber(9), 'inventory_quantity' => fake()->numberBetween(10, 15), 'product_id' => fake()->randomNumber(9)]]),
            '*/graphql.json' => Http::response(['data' => [
                'draftOrderDelete' => ['deletedId' => $draftOrderId],
            ]]),
        ]);

        DraftOrder::factory([
            'order_id' => $draftOrderId,
            'customer_shopify_id' => $customerId,
            'status' => 'draft',
        ])->create();

        $payload = [
            'customerId' => $customerId,
            'lineItems' => [],
        ];

        $response = $this->post('api/update-draft-order', $payload);

        $this->assertFalse($response->json('error'));
        $this->assertDatabaseMissing('draft_orders', [
            'order_id' => $draftOrderId,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'performer' => 'customer',
            'verb' => 'delete',
            'customer_id' => $payload['customerId'],
            'order_id' => $draftOrderId,
        ]);
    }

    public function testUpdateDraftOrderWithCreateEndpoint()
    {
        $draftOrderId = 'gid://shopify/DraftOrder/'.fake()->randomNumber(9);
        $customerId = fake()->randomNumber(9);

        $variantId = fake()->randomNumber(9);
        Http::fake([
            '*/customers/*.json' => Http::response(['customer' => ['id' => $customerId, 'first_name' => fake()->name, 'last_name' => fake()->name, 'tags' => 'lvl4, tag1, tear1']]),
            '*/variants/*.json' => Http::response(['variant' => ['id' => $variantId, 'inventory_quantity' => 20, 'product_id' => fake()->randomNumber(9)]]),
            '*/products/*.json' => Http::response(['product' => ['id' => fake()->randomNumber(9), 'title' => fake()->name]]),
            '*/draft_orders/*.json' => Http::response(['draft_order' => [
                'id' => 947207045277,
                'email' => 'usama.asghar7868@gmail.com',
                'taxes_included' => false,
                'currency' => 'EUR',
                'name' => '#D17',
                'status' => 'open',
                'line_items' => [
                    [
                        'id' => fake()->randomNumber(9),
                        'variant_id' => $variantId,
                        'title' => 'Brown Throw Pillows',
                        'variant_title' => null,
                        'quantity' => 12,
                        'price' => '20.54',
                        'applied_discount' => [
                            'description' => '',
                            'value' => '25',
                            'amount' => '7.50',
                            'value_type' => 'percentage',
                            'title' => 'Buy 2 Get 1 Free',
                        ],
                    ],
                    [
                        'id' => fake()->randomNumber(9),
                        'variant_id' => 44291365208221,
                        'title' => 'Brown Throw Pillows',
                        'variant_title' => null,
                        'quantity' => 4,
                        'price' => '20.54',
                        'applied_discount' => null,
                    ],
                ],
            ],
            ]),
            '*/graphql.json' => Http::response(['data' => [
                'draftOrderUpdate' => ['draftOrder' => ['id' => $draftOrderId]],
            ]]
            ),
        ]);

        $setting = Setting::factory()->create();
        $draftOrder = DraftOrder::factory([
            'order_id' => $draftOrderId,
            'customer_shopify_id' => $customerId,
            'status' => 'draft',
        ])->create();

        $payload = [
            'customerId' => $customerId,
            'lineItems' => [
                [
                    'variantId' => $variantId,
                    'qty' => 10,
                    'name' => fake()->name(),

                ],
                [
                    'variantId' => fake()->randomNumber(9),
                    'qty' => fake()->numberBetween(5, 10),
                    'name' => fake()->name(),

                ],
                [
                    'variantId' => fake()->randomNumber(9),
                    'qty' => fake()->numberBetween(1, 5),
                    'name' => fake()->name(),

                ],

            ],
        ];

        $response = $this->post('api/create-draft-order', $payload);

        $this->assertFalse($response->json('error'));

        $this->assertDatabaseHas('activity_logs', [
            'performer' => 'customer',
            'verb' => 'update',
            'customer_id' => $payload['customerId'],
            'order_id' => $draftOrderId,
        ]);
    }
}
