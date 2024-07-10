<?php

namespace Tests\Feature\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Tests\TestCase;

class ActivityLogControllerTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    public function testGetActivityLogsList(): void
    {
        $user = User::factory()->create();
        $activityLogs = ActivityLog::factory(20)->create();

        $response = $this->actingAs($user)->get('activity-log/list');

        $response->assertStatus(200);
        $response->assertViewIs('activity-log');
    }
}
