@extends('layouts.app')
@section('title', 'My Payslips')
@section('breadcrumb')<span class="text-sm font-semibold text-slate-900">My Payslips</span>@endsection
@section('content')
<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm">
        <thead><tr class="text-left text-xs text-slate-500 border-b border-slate-100"><th class="px-5 py-3">Period</th><th class="px-5 py-3">Dates</th><th class="px-5 py-3 text-right">Gross</th><th class="px-5 py-3 text-right">Deductions</th><th class="px-5 py-3 text-right">Net Salary</th><th class="px-5 py-3">Status</th><th class="px-5 py-3"></th></tr></thead>
        <tbody>
        @forelse($records as $r)
            <tr class="border-b border-slate-50">
                <td class="px-5 py-3 font-medium">{{ $r->period->name }}</td>
                <td class="px-5 py-3 text-slate-500">{{ $r->period->start_date->format('M d') }} – {{ $r->period->end_date->format('M d, Y') }}</td>
                <td class="px-5 py-3 text-right">₱{{ number_format($r->gross_earnings,2) }}</td>
                <td class="px-5 py-3 text-right text-red-600">₱{{ number_format($r->total_deductions,2) }}</td>
                <td class="px-5 py-3 text-right font-bold text-emerald-700">₱{{ number_format($r->net_salary,2) }}</td>
                <td class="px-5 py-3"><span class="px-2 py-0.5 rounded-full text-xs {{ $r->payment_status==='paid'?'bg-emerald-50 text-emerald-700':'bg-amber-50 text-amber-700' }}">{{ ucfirst($r->payment_status) }}</span></td>
                <td class="px-5 py-3"><a href="{{ route('payslips.show', $r) }}" class="text-indigo-600 text-xs font-medium mr-2">View</a><a href="{{ route('payslips.pdf', $r) }}" class="text-xs text-emerald-600">PDF</a></td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-5 py-8 text-center text-slate-400">No payslips available yet.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="p-4">{{ $records->links() }}</div>
</div>
@endsection
