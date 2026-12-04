<?php

namespace App\Http\Controllers;

use App\Models\SystemSetting;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function index()
    {
        $settings = SystemSetting::orderBy('group')->orderBy('key')->get()->groupBy('group');
        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable'],
        ]);

        foreach ($data['settings'] as $key => $value) {
            $existing = SystemSetting::where('key', $key)->first();
            SystemSetting::set($key, $value, $existing?->group ?? 'general');
        }

        AuditService::log('settings.updated', null, ['keys' => array_keys($data['settings'])]);
        return back()->with('success', 'Settings saved.');
    }
}
