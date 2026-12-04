@extends('layouts.app')
@section('title', 'Leave Requests')
@section('breadcrumb')<span class="text-sm font-semibold text-slate-900">Leave Management</span>@endsection
@section('content')
<div class="bg-white rounded-xl border border-slate-200">
    <div class="p-5 border-b border-slate-100 flex flex-wrap gap-3 items-center justify-between">
        <form method="GET" class="flex gap-2">
            <select name="status" class="rounded-lg border-slate-300 border text-sm px-3 py-2" onchange="this.form.submit()">
                <option value="">All statuses</option>
                @foreach(['pending','approved','rejected'] as $s)<option value="{{ $s }}" @selected(request('status')===$s)>{{ ucfirst($s) }}</option>@endforeach
            </select>
            <select name="department_id" class="rounded-lg border-slate-300 border text-sm px-3 py-2" onchange="this.form.submit()">
                <option value="">All departments</option>
                @foreach($departments as $d)<option value="{{ $d->id }}" @selected(request('department_id')==$d->id)>{{ $d->name }}</option>@endforeach
            </select>
        </form>
        <a href="{{ route('admin.leave.balances') }}" class="text-sm text-indigo-600 hover:underline">Manage Leave Balances →</a>
    </div>
    <table class="w-full text-sm">
        <thead><tr class="text-left text-xs text-slate-500 border-b border-slate-100"><th class="px-5 py-3">Employee</th><th class="px-5 py-3">Type</th><th class="px-5 py-3">Dates</th><th class="px-5 py-3">Days</th><th class="px-5 py-3">Reason</th><th class="px-5 py-3">Status</th><th class="px-5 py-3">Actions</th></tr></thead>
        <tbody>
        @forelse($requests as $r)
            <tr class="border-b border-slate-50 align-top">
                <td class="px-5 py-3"><div class="font-medium">{{ $r->employee->full_name }}</div><div class="text-xs text-slate-400">{{ $r->employee->department?->name }}</div></td>
                <td class="px-5 py-3">{{ $r->leaveType->name }}</td>
                <td class="px-5 py-3 text-slate-600">{{ $r->start_date->format('M d') }} – {{ $r->end_date->format('M d, Y') }}</td>
                <td class="px-5 py-3">{{ $r->days }}</td>
                <td class="px-5 py-3 text-slate-500 max-w-[200px] truncate" title="{{ $r->reason }}">{{ $r->reason }}</td>
                <td class="px-5 py-3"><span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $r->status==='approved'?'bg-emerald-50 text-emerald-700':($r->status==='rejected'?'bg-red-50 text-red-700':'bg-amber-50 text-amber-700') }}">{{ ucfirst($r->status) }}</span>
                    @if($r->remarks)<div class="text-xs text-slate-400 mt-1">{{ $r->remarks }}</div>@endif</td>
                <td class="px-5 py-3">
                    @if($r->status==='pending')
                    <div class="flex gap-1">
                        <form method="POST" action="{{ request()->routeIs('ceo.*') ? route('ceo.leave.approve', $r) : route('admin.leave.approve', $r) }}">@csrf<button class="text-xs bg-emerald-600 text-white px-2.5 py-1 rounded">Approve</button></form>
                        <form method="POST" action="{{ request()->routeIs('ceo.*') ? route('ceo.leave.reject', $r) : route('admin.leave.reject', $r) }}" class="flex gap-1">@csrf
                            <input name="remarks" placeholder="Reason" class="text-xs border rounded px-1.5 py-1 w-24">
                            <button class="text-xs bg-red-600 text-white px-2.5 py-1 rounded">Reject</button>
                        </form>
                    </div>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-5 py-8 text-center text-slate-400">No leave requests.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="p-4">{{ $requests->links() }}</div>
</div>
@endsection
