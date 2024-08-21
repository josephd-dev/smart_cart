<?php

namespace Tests\Feature\Controllers;

use App\Models\CustomerFacebookDetails;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FacebookAuthorizationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function testSaveCustomerFacebookDetails(): void
    {
        $payload = [
            'customer_shopify_id' => fake()->randomNumber(9),
            'customer_facebook_id' => fake()->randomNumber(9),
        ];

        $response = $this->post('api/facebook-authorization', $payload);

        $this->assertDatabaseHas('customer_facebook_details', [
            'customer_shopify_id' => $payload['customer_shopify_id'],
            'customer_facebook_id' => $payload['customer_facebook_id'],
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
