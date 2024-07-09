<?php

namespace Tests\Feature\Controllers;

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
}
