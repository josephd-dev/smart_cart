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

        $response = $this->actingAs($user)->get('activity-logs/list');

        $lastActivity = ActivityLog::latest()->first();
        $this->assertArrayHasKey('activityLogs', $response->json('data'));
    }
}
