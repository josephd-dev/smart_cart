<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;

class ActivityLogController extends Controller
{
    public function index()
    {
        $activityLogs = ActivityLog::latest()->paginate(10);

        return response()->json([
            'error' => false,
            'data' => [
                'activityLogs' => $activityLogs,
            ],
        ]);
    }
}
