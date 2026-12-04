<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeQrCode;
use App\Services\AuditService;
use App\Services\QRCodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class QrCodeController extends Controller
{
    public function generate(Employee $employee, QRCodeService $service)
    {
        abort_unless(auth()->user()->isAdmin() || auth()->user()->isCeo(), 403);

        $qr = $service->generateFor($employee, auth()->id());
        AuditService::log('qr.generated', $qr, ['employee_id' => $employee->id]);

        return back()->with('success', 'QR code regenerated for '.$employee->full_name.'.');
    }

    public function revoke(EmployeeQrCode $qrCode)
    {
        abort_unless(auth()->user()->isAdmin() || auth()->user()->isCeo(), 403);
        app(QRCodeService::class)->revoke($qrCode);
        AuditService::log('qr.revoked', $qrCode);
        return back()->with('success', 'QR code revoked.');
    }

    public function show(Employee $employee)
    {
        // Employees can view their own QR; admin/CEO can view any
        $user = auth()->user();
        $owns = $user->employee && $user->employee->id === $employee->id;
        abort_unless($owns || $user->isAdmin() || $user->isCeo(), 403);

        $employee->load(['department', 'position', 'activeQrCode']);
        abort_unless($employee->activeQrCode, 404, 'No active QR code. Ask HR to generate one.');

        return view('qr.show', compact('employee'));
    }

    public function download(Employee $employee)
    {
        $user = auth()->user();
        $owns = $user->employee && $user->employee->id === $employee->id;
        abort_unless($owns || $user->isAdmin() || $user->isCeo(), 403);

        $qr = $employee->activeQrCode;
        abort_unless($qr, 404);

        $svg = (string) app(QRCodeService::class)->qrImage($qr->payload(), 400);

        $headers = ['Content-Type' => 'image/svg+xml; charset=UTF-8'];

        // ?download=1 forces a real .svg file download (instead of displaying it)
        if (request()->boolean('download')) {
            $headers['Content-Disposition'] = 'attachment; filename="qr-'.$employee->employee_no.'.svg"';
        }

        return response($svg, 200, $headers);
    }

    public function idCard(Employee $employee)
    {
        abort_unless(auth()->user()->isAdmin() || auth()->user()->isCeo(), 403);
        $employee->load(['department', 'position', 'activeQrCode']);
        $qrSvg = $employee->activeQrCode
            ? app(QRCodeService::class)->qrImage($employee->activeQrCode->payload(), 300)
            : null;

        $pdf = Pdf::loadView('pdf.id-card', compact('employee', 'qrSvg'));
        return $pdf->download('id-card-'.$employee->employee_no.'.pdf');
    }
}