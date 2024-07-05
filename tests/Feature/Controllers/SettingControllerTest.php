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
            'tag1' => fake()->numberBetween(1, 10),
            'tag2' => fake()->numberBetween(1, 10),
            'tag3' => fake()->numberBetween(1, 10),
            'tag4' => fake()->numberBetween(1, 10),
            'tag5' => fake()->numberBetween(1, 10),
        ];

        $this->actingAs($user)->post('setting/create-or-update', $payload);

        $this->assertDatabaseHas('settings', [
            'tag1' => $payload['tag1'],
            'tag2' => $payload['tag2'],
            'tag3' => $payload['tag3'],
            'tag4' => $payload['tag4'],
            'tag5' => $payload['tag5'],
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
            'tag1' => fake()->numberBetween(1, 10),
            'tag2' => fake()->numberBetween(1, 10),
            'tag3' => fake()->numberBetween(1, 10),
            'tag4' => fake()->numberBetween(1, 10),
            'tag5' => fake()->numberBetween(1, 10),
        ];

        $this->actingAs($user)->post('setting/create-or-update', $payload);

        $this->assertDatabaseHas('settings', [
            'tag1' => $payload['tag1'],
            'tag2' => $payload['tag2'],
            'tag3' => $payload['tag3'],
            'tag4' => $payload['tag4'],
            'tag5' => $payload['tag5'],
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
