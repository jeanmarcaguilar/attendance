@extends('layouts.app')
@section('title', 'Payroll Detail')
@section('breadcrumb')<a href="{{ route('admin.reports.payroll') }}" class="text-sm text-slate-500 hover:underline">Payroll Reports</a><span class="text-sm text-slate-400 mx-1">/</span><span class="text-sm font-semibold text-slate-900">{{ $payrollPeriod->name }}</span>@endsection
@section('content')
<div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
    <div class="p-5 border-b border-slate-100 flex justify-between items-center">
        <div><h3 class="font-semibold">{{ $payrollPeriod->name }}</h3><div class="text-xs text-slate-500">{{ $payrollPeriod->start_date->format('M d, Y') }} – {{ $payrollPeriod->end_date->format('M d, Y') }} · {{ ucfirst(str_replace('_',' ',$payrollPeriod->status)) }}</div></div>
        <a href="{{ route('admin.reports.payroll.export', $payrollPeriod) }}" class="text-sm text-emerald-600 hover:underline">⬇ Export Excel</a>
    </div>
    <table class="w-full text-sm">
        <thead><tr class="text-left text-xs text-slate-500 border-b border-slate-100"><th class="px-4 py-3">Employee</th><th class="px-4 py-3">Dept</th><th class="px-4 py-3 text-right">Basic</th><th class="px-4 py-3 text-right">OT</th><th class="px-4 py-3 text-right">Holiday</th><th class="px-4 py-3 text-right">Allow.</th><th class="px-4 py-3 text-right">Gross</th><th class="px-4 py-3 text-right">Deductions</th><th class="px-4 py-3 text-right">Net</th></tr></thead>
        <tbody>
        @forelse($payrollPeriod->records as $r)
            <tr class="border-b border-slate-50">
                <td class="px-4 py-3 font-medium">{{ $r->employee->full_name }}<div class="text-xs text-slate-400">{{ $r->employee->employee_no }}</div></td>
                <td class="px-4 py-3 text-slate-500">{{ $r->employee->department?->name }}</td>
                <td class="px-4 py-3 text-right">₱{{ number_format($r->basic_salary,2) }}</td>
                <td class="px-4 py-3 text-right">₱{{ number_format($r->overtime_earnings,2) }}</td>
                <td class="px-4 py-3 text-right">₱{{ number_format($r->holiday_earnings,2) }}</td>
                <td class="px-4 py-3 text-right">₱{{ number_format($r->allowances,2) }}</td>
                <td class="px-4 py-3 text-right font-medium">₱{{ number_format($r->gross_earnings,2) }}</td>
                <td class="px-4 py-3 text-right text-red-600">₱{{ number_format($r->total_deductions,2) }}</td>
                <td class="px-4 py-3 text-right font-bold text-emerald-700">₱{{ number_format($r->net_salary,2) }}</td>
            </tr>
        @empty
            <tr><td colspan="9" class="px-4 py-8 text-center text-slate-400">No records.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
