<?php

namespace Tests\Feature\Controllers;

use App\Models\Setting;
use Tests\TestCase;

class DraftOrderControllerTest extends TestCase
{
    public function testCreateDraftOrder()
    {
        $setting = Setting::factory()->create();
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
        dd($response->json());
    }
}
