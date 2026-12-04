<?php

namespace App\Http\Controllers;

use App\Models\KioskDevice;
use App\Services\AttendanceService;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;

/**
 * QR attendance scanner. Accessible to admins/CEO, or a registered kiosk device
 * (via device_token header) for unattended kiosks.
 */
class ScannerController extends Controller
{
    public function index(Request $request)
    {
        // Public kiosk page — no login required
        $kiosk = $this->resolveKiosk($request);
        return view('attendance.scan', ['kiosk' => $kiosk]);
    }

    public function scan(Request $request, AttendanceService $service)
    {
        // Only the admin-area route requires auth; the public kiosk route is open
        if ($request->routeIs('admin.scanner.scan')) {
            $this->authorizeScanner($request);
        }

        $validator = Validator::make($request->all(), [
            'token' => ['required', 'string', 'max:200'],
            'device_token' => ['nullable', 'string', 'max:100'],
            'pin' => ['nullable', 'string', 'max:20'],
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Invalid scan payload.'], 422);
        }

        $throttleKey = 'scan:'.($request->ip());
        if (RateLimiter::tooManyAttempts($throttleKey, 30)) {
            return response()->json(['success' => false, 'message' => 'Too many scans. Slow down.'], 429);
        }
        RateLimiter::hit($throttleKey, 60);

        $kiosk = $this->resolveKiosk($request);

        try {
            [$record, $event, $ctx] = $service->processScan($request->token, $kiosk);
        } catch (\DomainException $e) {
            AuditService::log('attendance.scan_rejected', null, ['token' => substr($request->token, 0, 20)]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        $employee = $record->employee->loadMissing(['department', 'position']);

        return response()->json([
            'success' => true,
            'event' => $event,
            'employee' => [
                'name' => $employee->full_name,
                'employee_no' => $employee->employee_no,
                'department' => $employee->department?->name,
                'position' => $employee->position?->title,
                'photo' => $employee->photo_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($employee->photo_path) : null,
            ],
            'time' => now()->format('h:i:s A'),
            'status' => $record->status,
            'late_minutes' => $record->late_minutes,
            'working_hours' => $record->working_hours,
            'message' => $event === 'time_in'
                ? ($record->late_minutes > 0 ? "Time-in recorded — LATE by {$record->late_minutes} min" : 'Time-in recorded successfully')
                : 'Time-out recorded — '.$record->working_hours.' hrs worked',
        ]);
    }

    private function authorizeScanner(Request $request): void
    {
        $user = $request->user();
        if ($user && ($user->isAdmin() || $user->isCeo())) {
            return;
        }
        // Kiosk devices authenticate via device_token on requests
        if ($request->filled('device_token') || $request->header('X-Kiosk-Token')) {
            $token = $request->input('device_token') ?? $request->header('X-Kiosk-Token');
            $device = KioskDevice::where('device_token', $token)->where('is_active', true)->first();
            if ($device) {
                return;
            }
        }
        abort(403, 'Scanner access requires an authorized kiosk or HR/CEO account.');
    }

    private function resolveKiosk(Request $request): ?KioskDevice
    {
        $token = $request->input('device_token') ?? $request->header('X-Kiosk-Token');
        if (!$token) {
            return null;
        }
        return KioskDevice::where('device_token', $token)->where('is_active', true)->first();
    }
}
