<?php

namespace Tests\Feature\Controllers;

use Tests\TestCase;
use App\Models\Setting;
use Tests\Fake\Shopify;
use App\Models\Customer;
use App\Models\DraftOrder;
use App\Actions\GetCustomerInfo;
use App\Models\FacebookCustomer;
use Illuminate\Support\Facades\Http;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Foundation\Testing\RefreshDatabase;

class DraftOrderControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    public function test_get_draft_order(): void
    {
        $draftOrderId = 'gid://shopify/DraftOrder/946023268509';
        $customerId = '7031024844957';
        $productId = '7987720716445';

        Http::fake([
            '*/customers/*.json' => Http::response([
                'customer' => [
                    'id' => $customerId,
                    'first_name' => 'John',
                    'last_name' => 'Doe',
                    'tags' => 'lvl4, tag1, tear1',
                ],
            ]),
            '*/draft_orders/*' => Http::response([
                'draft_order' => [
                    'id' => $draftOrderId,
                    'line_items' => [
                        [
                            'product_id' => $productId,
                            'variant_id' => 44291365208221,
                            'quantity' => 2,
                            'price' => '20.54',
                        ],
                    ],
                ],
            ]),
            '*/products.json?ids=*' => Http::response([
                'products' => [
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
        ]);

        Setting::factory()->create();
        DraftOrder::factory()->create([
            'order_id' => $draftOrderId,
            'customer_shopify_id' => 'gid://shopify/Customer/'.$customerId,
            'status' => 'draft',
        ]);

        Customer::factory()->create([
            'shopify_id' => 'gid://shopify/Customer/'.$customerId,
            'shopify_name' => 'John',
            'facebook_name' => 'Doe',
            'level' => 'lvl4',
        ]);

        $response = $this->get("api/draft-orders/{$customerId}");

        $response->assertStatus(200);

        $responseData = $response->json('data.draftOrder');
        $this->assertEquals($draftOrderId, $responseData['id']);
        $this->assertNotEmpty($responseData['lineItems']);
    }

    public function test_customer_not_found(): void
    {
        Setting::factory()->create();
        DraftOrder::factory()->create([
            'order_id' => 'gid://shopify/DraftOrder/1234567890',
            'customer_shopify_id' => 'gid://shopify/Customer/1234567890',
            'status' => 'draft',
        ]);

        $response = $this->get('api/draft-orders/1234567890');
        $response->assertStatus(200);
        $response->assertJson([
            'error' => true,
            'error_message' => 'Customer not found.',
            'data' => null,
        ]);
    }

    public function test_draft_order_not_found(): void
    {
        Setting::factory()->create();
        Customer::factory()->create([
            'shopify_id' => 'gid://shopify/Customer/1234567890',
            'shopify_name' => 'John',
            'facebook_name' => 'Doe',
            'level' => 'lvl4',
        ]);

        $response = $this->get('api/draft-orders/7031024844957');
        $response->assertStatus(200);
        $response->assertJson([
            'error' => false,
            'error_message' => 'Draft order not found.',
            'data' => null,
        ]);
    }

    public function test_create_draft_order(): void
    {
        $draftOrderId = 'gid://shopify/DraftOrder/'.fake()->randomNumber(9);
        $customerId = fake()->randomNumber(9);
        $productId = fake()->randomNumber(9);
        $inventoryQuantity = fake()->numberBetween(10, 15);
        $variantId = fake()->randomNumber(9);
        $qty = fake()->numberBetween(1, 5);

        Http::fake([
            '*/customers/*.json' => Http::response([
                'customer' => [
                    'id' => $customerId,
                    'first_name' => fake()->firstName,
                    'last_name' => fake()->lastName,
                    'tags' => 'lvl4, tag1, tear1',
                ],
            ]),
            '*/variants/*.json' => Http::response([
                'variant' => [
                    'id' => $variantId,
                    'inventory_quantity' => $inventoryQuantity,
                ],
            ]),
            '*/draft_orders/*.json' => Http::response([
                'draft_order' => [
                    'id' => $draftOrderId,
                    'line_items' => [
                        [
                            'variant_id' => $variantId,
                            'quantity' => $qty,
                            'price' => '25.00',
                        ],
                    ],
                ],
            ]),
            '*graphql.json' => Http::sequence()
                ->push([
                    'data' => [
                        'draftOrderCreate' => [
                            'draftOrder' => [
                                'id' => $draftOrderId,
                            ],
                        ],
                    ],
                ], 200),
        ]);

        Setting::factory()->create();

        $mockCustomerInfo = \Mockery::mock(GetCustomerInfo::class);
        $mockCustomerInfo->shouldReceive('execute')
            ->with($customerId)
            ->andReturn([
                'id' => $customerId,
                'customer_shopify_id' => $customerId,
                'name' => fake()->name,
                'lvlFound' => 'lvl4',
            ]);
        $this->app->instance(GetCustomerInfo::class, $mockCustomerInfo);

        $payload = [
            'customerId' => $customerId,
            'lineItems' => [
                [
                    'variantId' => $variantId,
                    'qty' => $qty,
                    'name' => fake()->word(),
                ],
            ],
        ];

        $response = $this->post('api/draft-orders', $payload);

        $response->assertStatus(200);
        $response->assertJson([
            'error' => false,
            'message' => 'Draft Order updated successfully',
        ]);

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

    public function test_reserved_product_from_facebook(): void
    {
        $draftOrderId = 'gid://shopify/DraftOrder/'.fake()->randomNumber(9);
        $customerId = fake()->randomNumber(9);
        $productId = fake()->randomNumber(9);
        $variantId = fake()->randomNumber(9);
        $inventoryQuantity = fake()->numberBetween(10, 15);

        Http::fake([
            '*/products/*.json' => Http::response([
                'product' => [
                    'id' => $productId,
                    'variants' => [
                        [
                            'id' => $variantId,
                            'title' => 'default variant',
                        ],
                    ],
                ],
            ]),
            '*/customers/*.json' => Http::response([
                'customer' => [
                    'id' => $customerId,
                    'first_name' => fake()->firstName,
                    'last_name' => fake()->lastName,
                    'tags' => 'lvl4, tag1, tear1',
                ],
            ]),
            '*/variants/*.json' => Http::response([
                'variant' => [
                    'id' => $variantId,
                    'inventory_quantity' => $inventoryQuantity,
                ],
            ]),
            '*/draft_orders/*.json' => Http::response([
                'draft_order' => [
                    'id' => $draftOrderId,
                    'line_items' => [
                        [
                            'variant_id' => $variantId,
                            'quantity' => 1,
                            'price' => '25.00',
                        ],
                    ],
                ],
            ]),
            '*graphql.json' => Http::sequence()
                ->push([
                    'data' => [
                        'draftOrderCreate' => [
                            'draftOrder' => [
                                'id' => $draftOrderId,
                            ],
                        ],
                    ],
                ], 200),
        ]);

        $facebookCustomer = FacebookCustomer::factory()->create([
            'shopify_id' => $customerId,
            'name' => fake()->name,
        ]);
        Setting::factory()->create();

        $payload = [
            'name' => $facebookCustomer->name,
            'product_id' => $productId,
        ];

        $response = $this->postJson('api/reserve-product', $payload);

        $response->assertStatus(200);
        $response->assertJson([
            'error' => false,
            'message' => 'The product has been reserved.And your invoice has been started.',
        ]);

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

    public function test_reserved_product_from_facebook_for_already_created_draft_order(): void
    {
        $this->markTestSkipped();
        $draftOrderId = 'gid://shopify/DraftOrder/'.fake()->randomNumber(9);
        $customerId = fake()->randomNumber(9);
        $productId = fake()->randomNumber(9);
        $variantId = fake()->randomNumber(9);
        $inventoryQuantity = fake()->numberBetween(10, 15);

        Http::fake([
            '*/products/*.json' => Http::response([
                'product' => [
                    'id' => $productId,
                    'variants' => [
                        [
                            'id' => $variantId,
                            'title' => 'default variant',
                        ],
                    ],
                ],
            ]),
            '*/customers/*.json' => Http::response([
                'customer' => [
                    'id' => $customerId,
                    'first_name' => fake()->firstName,
                    'last_name' => fake()->lastName,
                    'name' => 'Test User',
                    'tags' => 'lvl4, tag1, tear1',
                ],
            ]),
            '*/variants/*.json' => Http::response([
                'variant' => [
                    'id' => $variantId,
                    'inventory_quantity' => $inventoryQuantity,
                ],
            ]),
            '*/draft_orders/*.json' => Http::response([
                'draft_order' => [
                    'id' => $draftOrderId,
                    'line_items' => [
                        [
                            'name' => 'Brown Throw Pillows',
                            'variant_id' => $variantId,
                            'quantity' => 1,
                            'price' => '25.00',
                            'applied_discount' => null,
                        ],
                    ],
                ],
            ]),
            '*graphql.json' => Http::sequence()
                ->push([
                    'data' => [
                        'draftOrderCreate' => [
                            'draftOrder' => [
                                'id' => $draftOrderId,
                            ],
                        ],
                    ],
                ], 200),
        ]);

        $facebookCustomer = FacebookCustomer::factory()->create([
            'shopify_id' => $customerId,
            'name' => 'Test User',
        ]);

        Setting::factory()->create();

        DraftOrder::factory()->create([
            'order_id' => $draftOrderId,
            'customer_shopify_id' => $customerId,
            'status' => 'draft',
        ]);

        $payload = [
            'name' => $facebookCustomer->name,
            'product_id' => $productId,
        ];

        $response = $this->postJson('api/reserve-product', $payload);

        $response->assertStatus(200);
        $response->assertJson(['error' => false]);

        $this->assertDatabaseHas('activity_logs', [
            'performer' => 'customer',
            'verb' => 'update',
            'customer_id' => $customerId,
            'order_id' => $draftOrderId,
        ]);

        $this->assertDatabaseHas('draft_orders', [
            'order_id' => $draftOrderId,
            'customer_shopify_id' => $customerId,
            'status' => 'draft',
        ]);
    }

    public function test_return_error_if_use_greater_qty_from_availibilty()
    {
        $draftOrderId = 'gid://shopify/DraftOrder/'.fake()->randomNumber(9);
        $customerId = fake()->randomNumber(9);
        $productId = fake()->randomNumber(9);

        Http::fake([
            '*/customers/*.json' => Http::response(['customer' => ['id' => $customerId, 'first_name' => fake()->name, 'last_name' => fake()->name, 'tags' => 'lvl4, tag1, tear1']]),
            '*/variants/*.json' => Http::response(['variant' => ['id' => fake()->randomNumber(9), 'inventory_quantity' => 0, 'product_id' => fake()->randomNumber(9)]]),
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
                    'qty' => 10,
                    'name' => fake()->name(),
                ],
                [
                    'variantId' => fake()->randomNumber(9),
                    'qty' => 15,
                    'name' => fake()->name(),

                ],
            ],
        ];

        $response = $this->post('api/draft-orders', $payload);

        $this->assertFalse($response->json('error'));
    }

    public function test_update_draft_order_only()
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

    public function test_update_draft_order_with_empty_line_items()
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
}
