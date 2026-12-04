@extends('layouts.app')
@section('title', 'Payslip')
@section('breadcrumb')<a href="{{ route('employee.payslips') }}" class="text-sm text-slate-500 hover:underline">Payslips</a><span class="text-sm text-slate-400 mx-1">/</span><span class="text-sm font-semibold text-slate-900">{{ $payrollRecord->period->name }}</span>@endsection
@section('content')
@php $r = $payrollRecord; @endphp
<div class="max-w-3xl mx-auto space-y-4">
    <div class="flex justify-end gap-2">
        <a href="{{ route('payslips.pdf', $r) }}" class="bg-indigo-600 text-white text-sm px-4 py-2 rounded-lg">Download PDF</a>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-8">
        <div class="flex justify-between items-start mb-6">
            <div>
                <h2 class="text-xl font-bold">{{ config('app.name') }}</h2>
                <p class="text-sm text-slate-500">Payslip · {{ $r->period->name }}</p>
            </div>
            <div class="text-right text-sm">
                <div class="font-semibold">{{ $r->employee->full_name }}</div>
                <div class="text-slate-500">{{ $r->employee->employee_no }} · {{ $r->employee->department?->name }}</div>
                <div class="text-slate-500">{{ $r->employee->position?->title }}</div>
            </div>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6 text-sm">
            <div class="bg-slate-50 rounded-lg p-3"><div class="text-xs text-slate-500">Period</div><div class="font-medium">{{ $r->period->start_date->format('M d') }} – {{ $r->period->end_date->format('M d, Y') }}</div></div>
            <div class="bg-slate-50 rounded-lg p-3"><div class="text-xs text-slate-500">Salary Type</div><div class="font-medium capitalize">{{ $r->employee->salary_type }}</div></div>
            <div class="bg-slate-50 rounded-lg p-3"><div class="text-xs text-slate-500">Payment Status</div><div class="font-medium capitalize">{{ $r->payment_status }}</div></div>
            <div class="bg-slate-50 rounded-lg p-3"><div class="text-xs text-slate-500">Generated</div><div class="font-medium">{{ now()->format('M d, Y') }}</div></div>
        </div>
        <div class="grid md:grid-cols-2 gap-6">
            <div>
                <h4 class="text-xs font-semibold text-slate-500 uppercase mb-2">Earnings</h4>
                <table class="w-full text-sm">
                    <tbody>
                    <tr class="border-b"><td class="py-1.5">Basic Salary</td><td class="text-right">₱{{ number_format($r->basic_salary,2) }}</td></tr>
                    <tr class="border-b"><td class="py-1.5">Regular / Night Diff</td><td class="text-right">₱{{ number_format($r->regular_earnings,2) }}</td></tr>
                    <tr class="border-b"><td class="py-1.5">Overtime</td><td class="text-right">₱{{ number_format($r->overtime_earnings,2) }}</td></tr>
                    <tr class="border-b"><td class="py-1.5">Holiday Pay</td><td class="text-right">₱{{ number_format($r->holiday_earnings,2) }}</td></tr>
                    <tr class="border-b"><td class="py-1.5">Allowances</td><td class="text-right">₱{{ number_format($r->allowances,2) }}</td></tr>
                    <tr class="border-b"><td class="py-1.5">Bonuses</td><td class="text-right">₱{{ number_format($r->bonuses,2) }}</td></tr>
                    <tr class="font-semibold"><td class="py-1.5">Gross</td><td class="text-right">₱{{ number_format($r->gross_earnings,2) }}</td></tr>
                    </tbody>
                </table>
            </div>
            <div>
                <h4 class="text-xs font-semibold text-slate-500 uppercase mb-2">Deductions</h4>
                <table class="w-full text-sm">
                    <tbody>
                    <tr class="border-b"><td class="py-1.5">Absence</td><td class="text-right">₱{{ number_format($r->absence_deductions,2) }}</td></tr>
                    <tr class="border-b"><td class="py-1.5">Late</td><td class="text-right">₱{{ number_format($r->late_deductions,2) }}</td></tr>
                    <tr class="border-b"><td class="py-1.5">Undertime</td><td class="text-right">₱{{ number_format($r->undertime_deductions,2) }}</td></tr>
                    <tr class="border-b"><td class="py-1.5">Other</td><td class="text-right">₱{{ number_format($r->other_deductions,2) }}</td></tr>
                    <tr class="border-b"><td class="py-1.5">SSS</td><td class="text-right">₱{{ number_format($r->sss_contribution,2) }}</td></tr>
                    <tr class="border-b"><td class="py-1.5">PhilHealth</td><td class="text-right">₱{{ number_format($r->philhealth_contribution,2) }}</td></tr>
                    <tr class="border-b"><td class="py-1.5">Pag-IBIG</td><td class="text-right">₱{{ number_format($r->pagibig_contribution,2) }}</td></tr>
                    <tr class="border-b"><td class="py-1.5">Withholding Tax</td><td class="text-right">₱{{ number_format($r->withholding_tax,2) }}</td></tr>
                    <tr class="font-semibold"><td class="py-1.5">Total Deductions</td><td class="text-right text-red-600">₱{{ number_format($r->total_deductions,2) }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        @if($r->details)
        <div class="mt-6 bg-slate-50 rounded-lg p-4 text-xs text-slate-600">
            <span class="font-semibold">Attendance used:</span>
            Present {{ $r->details['present_days'] ?? 0 }} · Absent {{ $r->details['absent_days'] ?? 0 }} · Leave {{ $r->details['on_leave_days'] ?? 0 }} · Holiday {{ $r->details['holiday_days'] ?? 0 }} · Hours {{ $r->details['working_hours'] ?? 0 }} · OT {{ $r->details['overtime_hours'] ?? 0 }}h
        </div>
        @endif
        <div class="mt-6 flex justify-between items-center border-t border-slate-200 pt-4">
            <span class="text-sm text-slate-500">This is a computer-generated payslip and does not require a signature.</span>
            <div class="text-right"><div class="text-xs text-slate-500">Net Pay</div><div class="text-2xl font-bold text-emerald-700">₱{{ number_format($r->net_salary,2) }}</div></div>
        </div>
    </div>
</div>
@endsection
