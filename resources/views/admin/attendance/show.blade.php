@extends('layouts.app')
@section('title', 'Attendance Detail')
@section('breadcrumb')<a href="{{ route('admin.attendance.index') }}" class="text-sm text-slate-500 hover:underline">Attendance</a><span class="text-sm text-slate-400 mx-1">/</span><span class="text-sm font-semibold text-slate-900">{{ $attendanceRecord->work_date->format('M d, Y') }}</span>@endsection
@section('content')
@php $r = $attendanceRecord; @endphp
<div class="grid lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <h3 class="font-semibold mb-4">Record</h3>
        <dl class="text-sm space-y-2">
            <div class="flex justify-between"><dt class="text-slate-500">Employee</dt><dd class="font-medium">{{ $r->employee->full_name }}</dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">Status</dt><dd class="font-medium">{{ str_replace('_',' ',$r->status) }}</dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">Time In</dt><dd>{{ $r->time_in ? substr($r->time_in,0,5) : '—' }}</dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">Time Out</dt><dd>{{ $r->time_out ? substr($r->time_out,0,5) : '—' }}</dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">Late</dt><dd class="font-medium {{ $r->late_minutes > 0 ? 'text-amber-600' : '' }}">{{ $r->late_minutes }} min</dd></div>
            @if($r->late_minutes > 0)
            <div class="bg-amber-50 border border-amber-200 rounded-lg p-3 text-xs space-y-1">
                <div class="font-semibold text-amber-800">Late Arrival Details</div>
                @if($schedule)
                    <div class="flex justify-between"><span class="text-amber-700">Schedule</span><span class="font-medium">{{ $schedule->name }} ({{ substr($schedule->start_time,0,5) }} – {{ substr($schedule->end_time,0,5) }})</span></div>
                    <div class="flex justify-between"><span class="text-amber-700">Grace period</span><span class="font-medium">{{ $schedule->grace_period_minutes }} min</span></div>
                    <div class="flex justify-between"><span class="text-amber-700">Grace ends at</span><span class="font-medium">{{ \Carbon\Carbon::parse($r->work_date->toDateString().' '.$schedule->start_time)->addMinutes($schedule->grace_period_minutes)->format('h:i A') }}</span></div>
                @endif
                <div class="flex justify-between"><span class="text-amber-700">Actual time-in</span><span class="font-medium">{{ $r->time_in ? substr($r->time_in,0,5) : '—' }}</span></div>
                <div class="flex justify-between"><span class="text-amber-700">Late by</span><span class="font-bold text-amber-700">{{ $r->late_minutes }} min</span></div>
            </div>
            @endif
            <div class="flex justify-between"><dt class="text-slate-500">Undertime</dt><dd>{{ $r->undertime_minutes }} min</dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">Hours</dt><dd>{{ $r->working_hours }}h</dd></div>
            <div class="flex justify-between"><dt class="text-slate-500">OT</dt><dd>{{ $r->overtime_hours }}h</dd></div>
        </dl>
        @if($r->notes)<p class="mt-4 text-xs text-slate-500 bg-slate-50 rounded-lg p-3">{{ $r->notes }}</p>@endif
    </div>
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h3 class="font-semibold mb-3">Scan Events</h3>
            <table class="w-full text-sm">
                <thead><tr class="text-left text-xs text-slate-500 border-b"><th class="py-2">Type</th><th class="py-2">Time</th><th class="py-2">Source</th></tr></thead>
                <tbody>
                @forelse($r->events as $ev)
                    <tr class="border-b border-slate-50"><td class="py-2 capitalize">{{ str_replace('_',' ',$ev->event_type) }}</td><td>{{ $ev->scanned_at->format('M d h:i A') }}</td><td class="text-slate-500">{{ $ev->kiosk_device_id ? 'Kiosk' : 'Manual' }} · {{ $ev->ip_address }}</td></tr>
                @empty<tr><td colspan="3" class="py-4 text-slate-400">No events.</td></tr>@endforelse
                </tbody>
            </table>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h3 class="font-semibold mb-3">Adjust Record <span class="text-xs font-normal text-slate-400">(reason required, audited)</span></h3>
            <form method="POST" action="{{ route('admin.attendance.adjust', $r) }}" class="grid md:grid-cols-2 gap-3">
                @csrf
                <div><label class="text-xs text-slate-500">Time In</label><input type="time" name="time_in" value="{{ $r->time_in ? substr($r->time_in,0,5) : '' }}" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
                <div><label class="text-xs text-slate-500">Time Out</label><input type="time" name="time_out" value="{{ $r->time_out ? substr($r->time_out,0,5) : '' }}" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
                <div><label class="text-xs text-slate-500">Status</label>
                    <select name="status" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2">@foreach(\App\Models\AttendanceRecord::STATUSES as $s)<option value="{{ $s }}" @selected($r->status===$s)>{{ str_replace('_',' ',ucwords($s)) }}</option>@endforeach</select></div>
                <div><label class="text-xs text-slate-500">Reason *</label><input name="reason" required minlength="10" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2" placeholder="Why is this correction needed?"></div>
                <div class="md:col-span-2"><button class="bg-indigo-600 text-white text-sm px-4 py-2 rounded-lg">Save Correction</button></div>
            </form>
        </div>
        @if($r->adjustments->count())
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h3 class="font-semibold mb-3">Adjustment History</h3>
            @foreach($r->adjustments->sortByDesc('created_at') as $a)
                <div class="text-sm border-b border-slate-50 py-2">
                    <span class="text-slate-400 text-xs">{{ $a->created_at->format('M d, Y h:i A') }}</span> — {{ $a->adjustedBy?->name }}: {{ $a->reason }}
                </div>
            @endforeach
        </div>
        @endif
    </div>
</div>
@endsection
