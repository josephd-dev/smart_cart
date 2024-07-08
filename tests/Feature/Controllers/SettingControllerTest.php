<?php

namespace Tests\Feature\Controllers;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingControllerTest extends TestCase
{
    use RefreshDatabase;

    public function testCreateSetting()
    {
        $user = User::factory()->create();

        $payload = [
            'lvl1' => fake()->numberBetween(1, 10),
            'lvl2' => fake()->numberBetween(1, 10),
            'lvl3' => fake()->numberBetween(1, 10),
            'lvl4' => fake()->numberBetween(1, 10),
            'lvl5' => fake()->numberBetween(1, 10),
        ];

        $response = $this->actingAs($user)->post('setting/create-or-update', $payload);

        $this->assertDatabaseHas('settings', [
            'lvl1' => $payload['lvl1'],
            'lvl2' => $payload['lvl2'],
            'lvl3' => $payload['lvl3'],
            'lvl4' => $payload['lvl4'],
            'lvl5' => $payload['lvl5'],
        ]);
    }

    public function testGetSettingList()
    {
        $user = User::factory()->create();
        $setting = Setting::factory()->create();

        $response = $this->actingAs($user)->get('setting/list');

        $this->assertEquals($setting->toArray(), $response->json('data.setting'));
    }

    public function testUpdateSetting()
    {
        $user = User::factory()->create();
        Setting::factory(['id' => 1])->create();

        $payload = [
            'lvl1' => fake()->numberBetween(1, 10),
            'lvl2' => fake()->numberBetween(1, 10),
            'lvl3' => fake()->numberBetween(1, 10),
            'lvl4' => fake()->numberBetween(1, 10),
            'lvl5' => fake()->numberBetween(1, 10),
        ];

        $this->actingAs($user)->post('setting/create-or-update', $payload);

        $this->assertDatabaseHas('settings', [
            'lvl1' => $payload['lvl1'],
            'lvl2' => $payload['lvl2'],
            'lvl3' => $payload['lvl3'],
            'lvl4' => $payload['lvl4'],
            'lvl5' => $payload['lvl5'],
        ]);
    }

    public function testDeleteSetting()
    {
        $user = User::factory()->create();
        $setting = Setting::factory()->create();

        $response = $this->actingAs($user)->delete('setting/delete');

        $this->assertDatabaseMissing('settings', [
            'id' => $response->json('data.id'),
        ]);
    }
}
