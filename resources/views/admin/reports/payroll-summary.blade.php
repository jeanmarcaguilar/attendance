@extends('layouts.app')
@section('title', 'Payroll Reports')
@section('breadcrumb')<a href="{{ route('admin.reports.index') }}" class="text-sm text-slate-500 hover:underline">Reports</a><span class="text-sm text-slate-400 mx-1">/</span><span class="text-sm font-semibold text-slate-900">Payroll</span>@endsection
@section('content')
<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm">
        <thead><tr class="text-left text-xs text-slate-500 border-b border-slate-100"><th class="px-5 py-3">Period</th><th class="px-5 py-3">Dates</th><th class="px-5 py-3">Employees</th><th class="px-5 py-3">Net Total</th><th class="px-5 py-3">Status</th><th class="px-5 py-3"></th></tr></thead>
        <tbody>
        @forelse($periods as $p)
            <tr class="border-b border-slate-50">
                <td class="px-5 py-3 font-medium">{{ $p->name }}</td>
                <td class="px-5 py-3 text-slate-500">{{ $p->start_date->format('M d') }} – {{ $p->end_date->format('M d, Y') }}</td>
                <td class="px-5 py-3">{{ $p->records_count }}</td>
                <td class="px-5 py-3 font-medium">₱{{ number_format($p->totalNet()) }}</td>
                <td class="px-5 py-3 capitalize">{{ str_replace('_',' ',$p->status) }}</td>
                <td class="px-5 py-3"><a href="{{ route('admin.reports.payroll.detail', $p) }}" class="text-indigo-600 text-xs font-medium">Detail</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-5 py-8 text-center text-slate-400">No payroll periods.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
