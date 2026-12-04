@extends('layouts.app')
@section('title', 'Leave Report')
@section('breadcrumb')<a href="{{ route('admin.reports.index') }}" class="text-sm text-slate-500 hover:underline">Reports</a><span class="text-sm text-slate-400 mx-1">/</span><span class="text-sm font-semibold text-slate-900">Leave</span>@endsection
@section('content')
<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm">
        <thead><tr class="text-left text-xs text-slate-500 border-b border-slate-100"><th class="px-5 py-3">Employee</th><th class="px-5 py-3">Dept</th><th class="px-5 py-3">Type</th><th class="px-5 py-3">Dates</th><th class="px-5 py-3">Days</th><th class="px-5 py-3">Status</th><th class="px-5 py-3">Applied</th></tr></thead>
        <tbody>
        @forelse($requests as $r)
            <tr class="border-b border-slate-50">
                <td class="px-5 py-3 font-medium">{{ $r->employee->full_name }}</td>
                <td class="px-5 py-3 text-slate-500">{{ $r->employee->department?->name }}</td>
                <td class="px-5 py-3">{{ $r->leaveType->name }}</td>
                <td class="px-5 py-3">{{ $r->start_date->format('M d') }} – {{ $r->end_date->format('M d, Y') }}</td>
                <td class="px-5 py-3">{{ $r->days }}</td>
                <td class="px-5 py-3"><span class="px-2 py-0.5 rounded-full text-xs {{ $r->status==='approved'?'bg-emerald-50 text-emerald-700':($r->status==='rejected'?'bg-red-50 text-red-700':'bg-amber-50 text-amber-700') }}">{{ ucfirst($r->status) }}</span></td>
                <td class="px-5 py-3 text-slate-400">{{ $r->created_at->format('M d, Y') }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-5 py-8 text-center text-slate-400">No leave requests.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="p-4">{{ $requests->links() }}</div>
</div>
@endsection
