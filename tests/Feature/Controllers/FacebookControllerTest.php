<?php

namespace Tests\Feature\Controllers;

use App\Models\CustomerFacebookDetails;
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
            'customer_shopify_id' => $customerId,
            'customer_facebook_id' => fake()->randomNumber(9),
        ];

        $this->post('api/facebook-authorization', $payload);

        $this->assertDatabaseHas('customer_facebook_accounts', [
            'customer_shopify_id' => $payload['customer_shopify_id'],
            'customer_facebook_id' => $payload['customer_facebook_id'],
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

        $this->assertDatabaseHas('customer_facebook_accounts', [
            'shopify_id' => $payload['shopify_id'],
            'name' => $payload['name'],
        ]);
    }

    public function testUpdateCustomerFacebookDetails(): void
    {
        $customerFacebookDetails = CustomerFacebookDetails::factory([
            'customer_shopify_id' => fake()->randomNumber(9),
            'customer_facebook_id' => fake()->randomNumber(9),
        ])->create();

        $payload = [
            'customer_shopify_id' => $customerFacebookDetails->customer_shopify_id,
            'customer_facebook_id' => fake()->randomNumber(9),
        ];

        $response = $this->post('api/facebook-authorization', $payload);

        $this->assertDatabaseHas('customer_facebook_details', [
            'customer_shopify_id' => $payload['customer_shopify_id'],
            'customer_facebook_id' => $payload['customer_facebook_id'],
        ]);
    }
}
