<?php

namespace Tests\Feature\Controllers;

use App\Models\FacebookCustomer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FacebookControllerTest extends TestCase
{
    use RefreshDatabase;

    public function testSaveCustomerFacebookDetails(): void
    {
        $customerId = fake()->randomNumber(9);
        Http::fake([
            '*/customers/*.json' => Http::response(['customer' => ['id' => $customerId, 'first_name' => fake()->name, 'last_name' => fake()->name, 'tags' => 'lvl4, tag1, tear1']]),
        ]);

        $payload = [
            'shopify_id' => $customerId,
            'name' => fake()->name(),
        ];

        $this->post('api/facebook-account', $payload);

        $this->assertDatabaseHas('facebook_customers', [
            'shopify_id' => $payload['shopify_id'],
        ]);
    }

    public function testSaveCustomerFacebookDetailsWithNameOnly(): void
    {
        $customerId = fake()->randomNumber(9);

        $payload = [
            'shopify_id' => $customerId,
            'name' => fake()->name(),
        ];

        $this->post('api/facebook-account-with-name', $payload);

        $this->assertDatabaseHas('facebook_customers', [
            'shopify_id' => $payload['shopify_id'],
            'name' => $payload['name'],
        ]);
    }

    public function testUpdateCustomerFacebookDetails(): void
    {
        $customerFacebookDetails = FacebookCustomer::factory([
            'shopify_id' => fake()->randomNumber(9),
        ])->create();

        $payload = [
            'shopify_id' => $customerFacebookDetails->shopify_id,
        ];

        $response = $this->post('api/facebook-authorization', $payload);

        $this->assertDatabaseHas('facebook_customers', [
            'shopify_id' => $payload['shopify_id'],
        ]);
    }
}
