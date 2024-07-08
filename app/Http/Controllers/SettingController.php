<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function createOrUpdate(Request $request)
    {
        $request->validate([
            'lvl1' => ['required', 'numeric'],
            'lvl2' => ['required', 'numeric'],
            'lvl3' => ['required', 'numeric'],
            'lvl4' => ['required', 'numeric'],
            'lvl5' => ['required', 'numeric'],
        ]);

        $setting = Setting::firstOrNew();

        $setting->lvl1 = $request->lvl1;
        $setting->lvl2 = $request->lvl2;
        $setting->lvl3 = $request->lvl3;
        $setting->lvl4 = $request->lvl4;
        $setting->lvl5 = $request->lvl5;

        $setting->save();

        return response()->json([
            'error' => false,
            'message' => 'Setting added successfully',
        ]);
    }

    public function index()
    {
        $setting = Setting::first();

        return response()->json([
            'error' => false,
            'data' => [
                'setting' => $setting,
            ],
        ]);
    }

    public function delete()
    {
        $setting = Setting::first();
        $setting->delete();

        return response()->json([
            'error' => false,
            'data' => [
                'setting' => $setting->id,
            ],
        ]);
    }
}
