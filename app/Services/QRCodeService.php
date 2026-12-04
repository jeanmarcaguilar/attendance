<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\EmployeeQrCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QRCodeService
{
    /**
     * Generate a new active QR token for an employee.
     * Revokes any previously active tokens for that employee.
     */
    public function generateFor(Employee $employee, ?int $createdBy = null): EmployeeQrCode
    {
        return DB::transaction(function () use ($employee, $createdBy) {
            EmployeeQrCode::where('employee_id', $employee->id)
                ->where('is_active', true)
                ->update(['is_active' => false, 'revoked_at' => now()]);

            return EmployeeQrCode::create([
                'employee_id' => $employee->id,
                'token' => $this->newToken(),
                'is_active' => true,
                'created_by' => $createdBy,
            ]);
        });
    }

    public function revoke(EmployeeQrCode $qr): void
    {
        $qr->update(['is_active' => false, 'revoked_at' => now()]);
    }

    public function findByToken(string $token): ?EmployeeQrCode
    {
        // Accept raw token or full payload
        $token = str_starts_with($token, 'ATTENDFLOW:') ? substr($token, 11) : $token;

        return EmployeeQrCode::with('employee.department', 'employee.position', 'employee.workSchedule')
            ->where('token', $token)
            ->first();
    }

    /** Returns the QR code as SVG markup (always SVG, with a white background). */
    public function qrImage(string $payload, int $size = 220)
    {
        return QrCode::format('svg')->size($size)->margin(1)
            ->backgroundColor(255, 255, 255)->generate($payload);
    }

    /** SVG data URI, used for <img> tags inside PDFs (ID card). */
    public static function svgDataUri(string $payload, int $size = 300): string
    {
        $svg = (string) QrCode::format('svg')->size($size)->margin(1)->backgroundColor(255, 255, 255)->generate($payload);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    private function newToken(): string
    {
        do {
            $token = Str::random(48);
        } while (EmployeeQrCode::where('token', $token)->exists());

        return $token;
    }
}