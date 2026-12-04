@extends('layouts.app')
@section('title', 'Payroll: '.$payrollPeriod->name)
@section('breadcrumb')<a href="{{ route('admin.payroll.index') }}" class="text-sm text-slate-500 hover:underline">Payroll</a><span class="text-sm text-slate-400 mx-1">/</span><span class="text-sm font-semibold text-slate-900">{{ $payrollPeriod->name }}</span>@endsection
@section('content')
@php $p = $payrollPeriod; $user = auth()->user(); @endphp
<div class="space-y-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="font-bold text-lg">{{ $p->name }}</h2>
            <div class="text-sm text-slate-500">{{ $p->start_date->format('M d, Y') }} – {{ $p->end_date->format('M d, Y') }}</div>
            <div class="mt-1"><span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ ['draft'=>'bg-slate-100 text-slate-600','processing'=>'bg-blue-50 text-blue-700','pending_approval'=>'bg-amber-50 text-amber-700','approved'=>'bg-emerald-50 text-emerald-700','rejected'=>'bg-red-50 text-red-700','released'=>'bg-indigo-50 text-indigo-700','locked'=>'bg-slate-800 text-white'][$p->status] ?? '' }}">{{ ucfirst(str_replace('_',' ',$p->status)) }}</span></div>
        </div>
        <div class="flex flex-wrap gap-2">
            @if($user->isAdmin())
                @if($p->isEditable())
                    <form method="POST" action="{{ route('admin.payroll.generate', $p) }}">@csrf<button class="bg-indigo-600 text-white text-sm px-4 py-2 rounded-lg" onclick="return confirm('Generate/recompute payroll for all employees?')">Generate Payroll</button></form>
                    @if($p->records()->exists())
                    <form method="POST" action="{{ route('admin.payroll.submit', $p) }}">@csrf<button class="bg-amber-600 text-white text-sm px-4 py-2 rounded-lg" onclick="return confirm('Submit to CEO for approval?')">Submit for Approval</button></form>
                    @endif
                @endif
                @if(in_array($p->status, ['approved']))
                <form method="POST" action="{{ route('admin.payroll.release', $p) }}">@csrf<button class="bg-emerald-600 text-white text-sm px-4 py-2 rounded-lg" onclick="return confirm('Mark payroll as released/paid?')">Mark Released</button></form>
                @endif
            @endif
            @if($user->isCeo())
                @if($p->status === 'pending_approval')
                    <form method="POST" action="{{ route('hr.payroll.approve', $p) }}" class="flex gap-1">@csrf<input name="remarks" placeholder="Remarks (opt)" class="text-xs border rounded px-2 py-1.5 w-36"><button class="bg-emerald-600 text-white text-sm px-4 py-2 rounded-lg">Approve Payroll</button></form>
                    <form method="POST" action="{{ route('hr.payroll.reject', $p) }}" class="flex gap-1">@csrf<input name="remarks" placeholder="Reason *" required class="text-xs border rounded px-2 py-1.5 w-36"><button class="bg-red-600 text-white text-sm px-4 py-2 rounded-lg">Reject</button></form>
                @endif
                @if(in_array($p->status, ['approved','released']))
                    <form method="POST" action="{{ route('hr.payroll.lock', $p) }}">@csrf<button class="bg-slate-800 text-white text-sm px-4 py-2 rounded-lg" onclick="return confirm('Lock payroll permanently?')">Lock Payroll</button></form>
                @endif
            @endif
        </div>
    </div>

    @if($p->approvals->count())
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <h3 class="font-semibold mb-3">Approval History</h3>
        @foreach($p->approvals->sortBy('acted_at') as $a)
            <div class="text-sm border-b border-slate-50 py-2 flex justify-between">
                <span><span class="font-medium capitalize">{{ $a->action }}</span> by {{ $a->user->name }}@if($a->remarks) — <span class="text-slate-500">{{ $a->remarks }}</span>@endif</span>
                <span class="text-slate-400 text-xs">{{ $a->acted_at->format('M d, Y h:i A') }}</span>
            </div>
        @endforeach
    </div>
    @endif

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex justify-between items-center">
            <h3 class="font-semibold">Payroll Register ({{ $p->records->count() }} employees)</h3>
            @if($p->records->count())
                <a href="{{ route('admin.reports.payroll.export', $p) }}" class="text-sm text-indigo-600 hover:underline">Export Excel</a>
            @endif
        </div>
        <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="text-left text-xs text-slate-500 border-b border-slate-100 whitespace-nowrap">
                <th class="px-4 py-3">Employee</th><th class="px-4 py-3">Dept</th><th class="px-4 py-3 text-right">Gross</th><th class="px-4 py-3 text-right">Deductions</th><th class="px-4 py-3 text-right">Net</th><th class="px-4 py-3">Payslip</th>
            </tr></thead>
            <tbody>
            @forelse($p->records as $r)
                <tr class="border-b border-slate-50">
                    <td class="px-4 py-3"><div class="font-medium">{{ $r->employee->full_name }}</div><div class="text-xs text-slate-400">{{ $r->employee->employee_no }}</div></td>
                    <td class="px-4 py-3 text-slate-500">{{ $r->employee->department?->name }}</td>
                    <td class="px-4 py-3 text-right">₱{{ number_format($r->gross_earnings,2) }}</td>
                    <td class="px-4 py-3 text-right text-red-600">₱{{ number_format($r->total_deductions,2) }}</td>
                    <td class="px-4 py-3 text-right font-bold text-emerald-700">₱{{ number_format($r->net_salary,2) }}</td>
                    <td class="px-4 py-3"><a href="{{ route('payslips.pdf', $r) }}" class="text-xs text-indigo-600 hover:underline">PDF</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">No payroll records. Click "Generate Payroll".</td></tr>
            @endforelse
            </tbody>
            @if($p->records->count())
            <tfoot><tr class="bg-slate-50 font-semibold text-sm">
                <td class="px-4 py-3" colspan="2">Totals</td>
                <td class="px-4 py-3 text-right">₱{{ number_format($p->records->sum('gross_earnings'),2) }}</td>
                <td class="px-4 py-3 text-right text-red-600">₱{{ number_format($p->records->sum('total_deductions'),2) }}</td>
                <td class="px-4 py-3 text-right text-emerald-700">₱{{ number_format($p->records->sum('net_salary'),2) }}</td>
                <td></td>
            </tr></tfoot>
            @endif
        </table>
        </div>
    </div>
</div>
@endsection
