@extends('layouts.app')
@section('title', 'My Attendance')
@section('breadcrumb')<span class="text-sm font-semibold text-slate-900">My Attendance</span>@endsection
@section('content')
<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm">
        <thead><tr class="text-left text-xs text-slate-500 border-b border-slate-100"><th class="px-5 py-3">Date</th><th class="px-5 py-3">Status</th><th class="px-5 py-3">Time In</th><th class="px-5 py-3">Time Out</th><th class="px-5 py-3">Late</th><th class="px-5 py-3">Hours</th><th class="px-5 py-3">OT</th></tr></thead>
        <tbody>
        @forelse($records as $r)
            <tr class="border-b border-slate-50">
                <td class="px-5 py-3 font-medium">{{ $r->work_date->format('M d, Y') }} <span class="text-xs text-slate-400">{{ $r->work_date->format('D') }}</span></td>
                <td class="px-5 py-3"><span class="px-2 py-0.5 rounded-full text-xs {{ in_array($r->status,['present','on_leave','holiday'])?'bg-emerald-50 text-emerald-700':(in_array($r->status,['late','undertime','half_day','missing_time_out'])?'bg-amber-50 text-amber-700':(in_array($r->status,['absent']?'bg-red-50 text-red-700':'bg-slate-100 text-slate-500'))) }}">{{ str_replace('_',' ',ucwords($r->status)) }}</span></td>
                <td class="px-5 py-3">{{ $r->time_in ? substr($r->time_in,0,5) : '—' }}</td>
                <td class="px-5 py-3">{{ $r->time_out ? substr($r->time_out,0,5) : '—' }}</td>
                <td class="px-5 py-3">{{ $r->late_minutes }}m</td>
                <td class="px-5 py-3">{{ $r->working_hours }}h</td>
                <td class="px-5 py-3">{{ $r->overtime_hours }}h</td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-5 py-8 text-center text-slate-400">No attendance records yet.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="p-4">{{ $records->links() }}</div>
</div>
@endsection
