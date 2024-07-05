<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function createOrUpdate(Request $request)
    {
        $request->validate([
            'tag1' => ['required', 'numeric'],
            'tag2' => ['required', 'numeric'],
            'tag3' => ['required', 'numeric'],
            'tag4' => ['required', 'numeric'],
            'tag5' => ['required', 'numeric'],
        ]);

        $setting = Setting::firstOrNew();

        $setting->tag1 = $request->tag1;
        $setting->tag2 = $request->tag2;
        $setting->tag3 = $request->tag3;
        $setting->tag4 = $request->tag4;
        $setting->tag5 = $request->tag5;
        $setting->save();

        return redirect()->back()->with(['success' => 'Setting Added Successfully']);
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
