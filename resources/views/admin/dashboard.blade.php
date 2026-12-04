@extends('layouts.app')
@section('title', 'HR Dashboard')
@section('breadcrumb')<span class="text-sm font-semibold text-slate-900">HR Dashboard · {{ $today->format('l, M d, Y') }}</span>@endsection
@section('content')
<div class="grid grid-cols-2 md:grid-cols-4 xl:grid-cols-8 gap-4 mb-6">
    @php
    $cards = [
        ['Total Employees', $totalEmployees, 'users', 'indigo'],
        ['Present Today', $present, 'user-check', 'emerald'],
        ['Absent', $absent, 'user-x', 'red'],
        ['Late', $late, 'clock', 'amber'],
        ['On Leave', $onLeave, 'calendar-days', 'blue'],
        ['Missing Time-out', $missingOut, 'alert-triangle', 'orange'],
        ['Pending Leave', $pendingLeave->count(), 'file-clock', 'violet'],
        ['Pending OT', $pendingOt->count(), 'timer', 'cyan'],
    ];
    @endphp
    @foreach($cards as [$label,$value,$icon,$color])
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="flex items-center justify-between">
            <div><div class="text-xl font-bold text-slate-900">{{ $value }}</div><div class="text-[11px] text-slate-500 mt-0.5">{{ $label }}</div></div>
            <div class="w-9 h-9 rounded-lg bg-{{ $color }}-50 text-{{ $color }}-600 flex items-center justify-center"><i data-lucide="{{ $icon }}" class="w-4 h-4"></i></div>
        </div>
    </div>
    @endforeach
</div>

<div class="grid lg:grid-cols-3 gap-6 mb-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <h3 class="font-semibold text-slate-900 mb-3">Quick Actions</h3>
        <div class="grid grid-cols-2 gap-2">
            <a href="{{ route('admin.employees.create') }}" class="flex items-center gap-2 border border-slate-200 rounded-lg px-3 py-2.5 text-sm hover:border-indigo-300 hover:bg-indigo-50"><i data-lucide="user-plus" class="w-4 h-4 text-indigo-600"></i> Register Employee</a>
            <a href="{{ route('admin.scanner') }}" class="flex items-center gap-2 border border-slate-200 rounded-lg px-3 py-2.5 text-sm hover:border-indigo-300 hover:bg-indigo-50"><i data-lucide="camera" class="w-4 h-4 text-indigo-600"></i> QR Scanner</a>
            <a href="{{ route('admin.attendance.index') }}" class="flex items-center gap-2 border border-slate-200 rounded-lg px-3 py-2.5 text-sm hover:border-indigo-300 hover:bg-indigo-50"><i data-lucide="scan-line" class="w-4 h-4 text-indigo-600"></i> Attendance</a>
            <a href="{{ route('admin.leave.index') }}" class="flex items-center gap-2 border border-slate-200 rounded-lg px-3 py-2.5 text-sm hover:border-indigo-300 hover:bg-indigo-50"><i data-lucide="calendar-days" class="w-4 h-4 text-indigo-600"></i> Process Leave</a>
            <a href="{{ route('admin.payroll.create') }}" class="flex items-center gap-2 border border-slate-200 rounded-lg px-3 py-2.5 text-sm hover:border-indigo-300 hover:bg-indigo-50"><i data-lucide="wallet" class="w-4 h-4 text-indigo-600"></i> Prepare Payroll</a>
            <a href="{{ route('admin.reports.index') }}" class="flex items-center gap-2 border border-slate-200 rounded-lg px-3 py-2.5 text-sm hover:border-indigo-300 hover:bg-indigo-50"><i data-lucide="bar-chart-3" class="w-4 h-4 text-indigo-600"></i> Reports</a>
            <a href="{{ route('my.qr') }}" class="flex items-center gap-2 border border-slate-200 rounded-lg px-3 py-2.5 text-sm hover:border-indigo-300 hover:bg-indigo-50"><i data-lucide="qr-code" class="w-4 h-4 text-indigo-600"></i> My QR Code</a>
        </div>
        <div class="mt-4 text-xs text-slate-500">Payroll periods in draft/processing: <span class="font-semibold text-slate-700">{{ $pendingPayroll }}</span></div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <div class="flex items-center justify-between mb-3">
            <h3 class="font-semibold text-slate-900">Pending Leave Requests</h3>
            <a href="{{ route('admin.leave.index') }}" class="text-xs text-indigo-600 hover:underline">View all</a>
        </div>
        <div class="space-y-2">
            @forelse($pendingLeave as $req)
                <div class="border border-slate-200 rounded-lg p-3 text-sm">
                    <div class="font-medium">{{ $req->employee->full_name }}</div>
                    <div class="text-xs text-slate-500">{{ $req->leaveType->name }} · {{ $req->start_date->format('M d') }}–{{ $req->end_date->format('M d') }} · {{ $req->days }} day(s)</div>
                </div>
            @empty
                <p class="text-sm text-slate-400">No pending requests.</p>
            @endforelse
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <div class="flex items-center justify-between mb-3">
            <h3 class="font-semibold text-slate-900">Pending Overtime</h3>
            <a href="{{ route('admin.overtime.index') }}" class="text-xs text-indigo-600 hover:underline">View all</a>
        </div>
        <div class="space-y-2">
            @forelse($pendingOt as $ot)
                <div class="border border-slate-200 rounded-lg p-3 text-sm">
                    <div class="font-medium">{{ $ot->employee->full_name }}</div>
                    <div class="text-xs text-slate-500">{{ $ot->work_date->format('M d') }} · {{ substr($ot->start_time,0,5) }}–{{ substr($ot->end_time,0,5) }} · {{ $ot->hours }}h</div>
                </div>
            @empty
                <p class="text-sm text-slate-400">No pending requests.</p>
            @endforelse
        </div>
    </div>
</div>

<div class="bg-white rounded-xl border border-slate-200 p-5">
    <h3 class="font-semibold text-slate-900 mb-4">Recent Scan Activity</h3>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="text-left text-xs text-slate-500 border-b border-slate-100">
                <th class="pb-2 font-medium">Employee</th><th class="pb-2 font-medium">Department</th><th class="pb-2 font-medium">Event</th><th class="pb-2 font-medium">Time</th>
            </tr></thead>
            <tbody>
            @forelse($recentEvents as $ev)
                <tr class="border-b border-slate-50">
                    <td class="py-2.5 font-medium">{{ $ev->employee->full_name }}</td>
                    <td class="py-2.5 text-slate-500">{{ $ev->employee->department?->name }}</td>
                    <td class="py-2.5"><span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $ev->event_type==='time_in' ? 'bg-emerald-50 text-emerald-700' : 'bg-blue-50 text-blue-700' }}">{{ str_replace('_',' ',$ev->event_type) }}</span></td>
                    <td class="py-2.5 text-slate-500">{{ $ev->scanned_at->format('h:i A') }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-6 text-center text-slate-400">No scan events yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
