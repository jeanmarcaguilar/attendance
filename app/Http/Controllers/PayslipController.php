<?php

namespace App\Http\Controllers;

use App\Models\PayrollRecord;
use App\Services\AuditService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class PayslipController extends Controller
{
    /** Employees can only view/download their own payslips. */
    public function show(Request $request, PayrollRecord $payrollRecord)
    {
        $this->authorizeAccess($request, $payrollRecord);
        $payrollRecord->load(['employee.department', 'employee.position', 'period', 'items']);
        return view('payslip.show', compact('payrollRecord'));
    }

    public function pdf(Request $request, PayrollRecord $payrollRecord)
    {
        $this->authorizeAccess($request, $payrollRecord);
        $payrollRecord->load(['employee.department', 'employee.position', 'period', 'items']);

        $pdf = Pdf::loadView('pdf.payslip', [
            'record' => $payrollRecord,
            'companyName' => config('app.name'),
        ])->setPaper('a4');

        AuditService::log('payslip.downloaded', $payrollRecord);
        return $pdf->download('payslip-'.$payrollRecord->employee->employee_no.'-'.$payrollRecord->period->name.'.pdf');
    }

    private function authorizeAccess(Request $request, PayrollRecord $record): void
    {
        $user = $request->user();
        $employee = $user->employee;

        $isOwner = $employee && $employee->id === $record->employee_id;
        $isPrivileged = $user->isAdmin() || $user->isCeo();

        // Employees can only see payslips from approved/released/locked periods
        if ($isOwner) {
            abort_unless(in_array($record->period->status, ['approved', 'released', 'locked']), 403,
                'Payslip is not yet available.');
            return;
        }

        abort_unless($isPrivileged, 403);
    }
}
