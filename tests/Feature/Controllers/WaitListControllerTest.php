<?php

namespace Tests\Feature\Controllers;

use Tests\TestCase;
use App\Models\Customer;
use App\Models\WaitList;
use Illuminate\Support\Facades\Http;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Foundation\Testing\RefreshDatabase;

class WaitListControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    public function test_admin_can_view_all_waitlists(): void
    {
        $customerId1 = $this->faker->randomNumber(9);
        $customerId2 = $this->faker->randomNumber(9);
        $productId1 = $this->faker->randomNumber(9);
        $productId2 = $this->faker->randomNumber(9);

        // Create customers
        $customer1 = Customer::factory()->create([
            'shopify_id' => 'gid://shopify/Customer/'.$customerId1,
            'shopify_name' => 'John Doe',
            'facebook_name' => 'John',
            'level' => 'lvl4',
        ]);

        $customer2 = Customer::factory()->create([
            'shopify_id' => 'gid://shopify/Customer/'.$customerId2,
            'shopify_name' => 'Jane Smith',
            'facebook_name' => 'Jane',
            'level' => 'lvl5',
        ]);

        // Create waitlists
        $waitlist1 = WaitList::factory()->create([
            'customer_id' => $customer1->id,
            'shopify_product_id' => $productId1,
        ]);

        $waitlist2 = WaitList::factory()->create([
            'customer_id' => $customer2->id,
            'shopify_product_id' => $productId2,
        ]);

        // Mock Shopify API response
        Http::fake([
            '*graphql.json' => Http::response([
                'data' => [
                    'nodes' => [
                        [
                            'id' => "gid://shopify/Product/{$productId1}",
                            'title' => 'Test Product 1',
                            'featuredImage' => [
                                'url' => 'https://example.com/image1.jpg',
                            ],
                            'handle' => 'test-product-1',
                        ],
                        [
                            'id' => "gid://shopify/Product/{$productId2}",
                            'title' => 'Test Product 2',
                            'featuredImage' => [
                                'url' => 'https://example.com/image2.jpg',
                            ],
                            'handle' => 'test-product-2',
                        ],
                    ],
                ],
            ]),
        ]);

        $response = $this->get('/api/waitlists');

        $response->assertStatus(200);
        $response->assertJson([
            'error' => false,
            'message' => 'All waitlists retrieved successfully.',
        ]);

        $responseData = $response->json('data');
        $this->assertCount(2, $responseData);

        // Check first waitlist
        $this->assertEquals($waitlist1->id, $responseData[0]['waitlist_id']);
        $this->assertEquals($productId1, $responseData[0]['shopify_product_id']);
        $this->assertEquals('John Doe', $responseData[0]['customer']['shopify_name']);
        $this->assertEquals('John', $responseData[0]['customer']['facebook_name']);
        $this->assertEquals('lvl4', $responseData[0]['customer']['level']);
        $this->assertEquals('Test Product 1', $responseData[0]['product']['title']);

        // Check second waitlist
        $this->assertEquals($waitlist2->id, $responseData[1]['waitlist_id']);
        $this->assertEquals($productId2, $responseData[1]['shopify_product_id']);
        $this->assertEquals('Jane Smith', $responseData[1]['customer']['shopify_name']);
        $this->assertEquals('Jane', $responseData[1]['customer']['facebook_name']);
        $this->assertEquals('lvl5', $responseData[1]['customer']['level']);
        $this->assertEquals('Test Product 2', $responseData[1]['product']['title']);
    }

    public function test_admin_can_view_empty_waitlists(): void
    {
        $response = $this->get('/api/waitlists');

        $response->assertStatus(200);
        $response->assertJson([
            'error' => false,
            'message' => 'No waitlists found.',
            'data' => [],
        ]);
    }

    public function test_customer_can_view_their_waitlist(): void
    {
        $customerId = $this->faker->randomNumber(9);
        $productId = $this->faker->randomNumber(9);

        // Create customer
        $customer = Customer::factory()->create([
            'shopify_id' => 'gid://shopify/Customer/'.$customerId,
            'shopify_name' => 'John Doe',
            'facebook_name' => 'John',
            'level' => 'lvl4',
        ]);

        // Create waitlist
        $waitlist = WaitList::factory()->create([
            'customer_id' => $customer->id,
            'shopify_product_id' => $productId,
        ]);

        // Mock Shopify API response
        Http::fake([
            '*graphql.json' => Http::response([
                'data' => [
                    'nodes' => [
                        [
                            'id' => "gid://shopify/Product/{$productId}",
                            'title' => 'Test Product',
                            'featuredImage' => [
                                'url' => 'https://example.com/image.jpg',
                            ],
                            'handle' => 'test-product',
                        ],
                    ],
                ],
            ]),
        ]);

        $response = $this->get("/api/waitlists/{$customerId}");

        $response->assertStatus(200);
        $response->assertJson([
            'error' => false,
            'message' => 'Waitlist retrieved successfully.',
        ]);

        $responseData = $response->json('data');
        $this->assertCount(1, $responseData);
        $this->assertEquals($waitlist->id, $responseData[0]['waitlist_id']);
        $this->assertEquals($productId, $responseData[0]['shopify_product_id']);
        $this->assertEquals('Test Product', $responseData[0]['product']['title']);
    }

    public function test_customer_not_found_for_waitlist(): void
    {
        $nonExistentCustomerId = $this->faker->randomNumber(9);

        $response = $this->get("/api/waitlists/{$nonExistentCustomerId}");

        $response->assertStatus(200);
        $response->assertJson([
            'error' => true,
            'message' => 'Customer not found.',
            'data' => null,
        ]);
    }

    public function test_customer_waitlist_empty(): void
    {
        $customerId = $this->faker->randomNumber(9);

        // Create customer but no waitlist items
        Customer::factory()->create([
            'shopify_id' => 'gid://shopify/Customer/'.$customerId,
            'shopify_name' => 'John Doe',
            'facebook_name' => 'John',
            'level' => 'lvl4',
        ]);

        $response = $this->get("/api/waitlists/{$customerId}");

        $response->assertStatus(200);
        $response->assertJson([
            'error' => false,
            'message' => 'Waitlist retrieved successfully.',
            'data' => [],
        ]);
    }
}
