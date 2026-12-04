<?php

namespace App\Http\Controllers;

use App\Models\KioskDevice;
use App\Services\AttendanceService;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class KioskController extends Controller
{
    public function index()
    {
        $devices = KioskDevice::with('registrar')->latest()->paginate(15);
        return view('admin.kiosks.index', compact('devices'));
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'location' => ['nullable', 'string', 'max:150'],
        ]);
        $device = KioskDevice::create($data + [
            'device_token' => Str::random(48),
            'registered_by' => $request->user()->id,
        ]);
        AuditService::log('kiosk.created', $device);
        return back()->with('success', 'Kiosk registered. Token: '.$device->device_token);
    }

    public function destroy(KioskDevice $kiosk)
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $kiosk->update(['is_active' => false]);
        AuditService::log('kiosk.deactivated', $kiosk);
        return back()->with('success', 'Kiosk deactivated.');
    }
}
