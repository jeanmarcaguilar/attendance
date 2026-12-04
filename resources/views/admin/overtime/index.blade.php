@extends('layouts.app')
@section('title', 'Overtime Requests')
@section('breadcrumb')<span class="text-sm font-semibold text-slate-900">Overtime Management</span>@endsection
@section('content')
<div class="bg-white rounded-xl border border-slate-200">
    <div class="p-5 border-b border-slate-100">
        <form method="GET" class="flex gap-2">
            <select name="status" class="rounded-lg border-slate-300 border text-sm px-3 py-2" onchange="this.form.submit()">
                <option value="">All statuses</option>
                @foreach(['pending','approved','verified','rejected'] as $s)<option value="{{ $s }}" @selected(request('status')===$s)>{{ ucfirst($s) }}</option>@endforeach
            </select>
        </form>
    </div>
    <table class="w-full text-sm">
        <thead><tr class="text-left text-xs text-slate-500 border-b border-slate-100"><th class="px-5 py-3">Employee</th><th class="px-5 py-3">Date</th><th class="px-5 py-3">Time</th><th class="px-5 py-3">Hours</th><th class="px-5 py-3">Reason</th><th class="px-5 py-3">Status</th><th class="px-5 py-3">Actions</th></tr></thead>
        <tbody>
        @forelse($requests as $r)
            <tr class="border-b border-slate-50 align-top">
                <td class="px-5 py-3"><div class="font-medium">{{ $r->employee->full_name }}</div><div class="text-xs text-slate-400">{{ $r->employee->department?->name }}</div></td>
                <td class="px-5 py-3">{{ $r->work_date->format('M d, Y') }}</td>
                <td class="px-5 py-3 text-slate-600">{{ substr($r->start_time,0,5) }}–{{ substr($r->end_time,0,5) }}</td>
                <td class="px-5 py-3 font-medium">{{ $r->hours }}h</td>
                <td class="px-5 py-3 text-slate-500 max-w-[220px] truncate" title="{{ $r->reason }}">{{ $r->reason }}</td>
                <td class="px-5 py-3"><span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $r->status==='verified'?'bg-emerald-50 text-emerald-700':($r->status==='approved'?'bg-blue-50 text-blue-700':($r->status==='rejected'?'bg-red-50 text-red-700':'bg-amber-50 text-amber-700')) }}">{{ ucfirst($r->status) }}</span>
                    @if($r->remarks)<div class="text-xs text-slate-400 mt-1">{{ $r->remarks }}</div>@endif</td>
                <td class="px-5 py-3">
                    <div class="flex gap-1 flex-wrap">
                        @if($r->status==='pending')
                            <form method="POST" action="{{ request()->routeIs('ceo.*') ? route('ceo.overtime.approve', $r) : route('admin.overtime.approve', $r) }}">@csrf<button class="text-xs bg-emerald-600 text-white px-2.5 py-1 rounded">Approve</button></form>
                            <form method="POST" action="{{ request()->routeIs('ceo.*') ? route('ceo.overtime.reject', $r) : route('admin.overtime.reject', $r) }}" class="flex gap-1">@csrf<input name="remarks" placeholder="Reason" class="text-xs border rounded px-1.5 py-1 w-20"><button class="text-xs bg-red-600 text-white px-2.5 py-1 rounded">Reject</button></form>
                        @elseif($r->status==='approved')
                            <form method="POST" action="{{ request()->routeIs('ceo.*') ? route('admin.overtime.verify', $r) : route('admin.overtime.verify', $r) }}">@csrf<button class="text-xs bg-indigo-600 text-white px-2.5 py-1 rounded">Verify for Payroll</button></form>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-5 py-8 text-center text-slate-400">No overtime requests.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="p-4">{{ $requests->links() }}</div>
</div>
@endsection
