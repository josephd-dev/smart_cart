<?php

namespace Tests\Feature\Controllers;

use App\Clients\Shopify\Client;
use Tests\TestCase;

class SettingControllerTest extends TestCase
{
    public function testCreateSetting()
    {
        $client = app(Client::class, ['storeName' => 'usamaasgharstore.myshopify.com', 'accessToken' => '***REMOVED***']);

        $storeInfo = $client->storeInfo();
        dd($storeInfo);
    }
}
