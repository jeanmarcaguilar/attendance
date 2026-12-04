@extends('layouts.app')
@section('title', 'Attendance Records')
@section('breadcrumb')<span class="text-sm font-semibold text-slate-900">Attendance Records</span>@endsection
@section('content')
<div class="bg-white rounded-xl border border-slate-200">
    <div class="p-5 border-b border-slate-100">
        <form method="GET" class="flex flex-wrap gap-2 items-center">
            <input type="date" name="date" value="{{ request('date') }}" class="rounded-lg border-slate-300 border text-sm px-3 py-2">
            <input type="month" name="month" value="{{ request('month') }}" class="rounded-lg border-slate-300 border text-sm px-3 py-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Employee name/ID…" class="rounded-lg border-slate-300 border text-sm px-3 py-2 w-48">
            <select name="department_id" class="rounded-lg border-slate-300 border text-sm px-3 py-2"><option value="">All depts</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected(request('department_id')==$d->id)>{{ $d->name }}</option>@endforeach</select>
            <select name="status" class="rounded-lg border-slate-300 border text-sm px-3 py-2"><option value="">All statuses</option>@foreach(\App\Models\AttendanceRecord::STATUSES as $s)<option value="{{ $s }}" @selected(request('status')===$s)>{{ str_replace('_',' ',ucwords($s)) }}</option>@endforeach</select>
            <button class="bg-slate-800 text-white text-sm px-4 py-2 rounded-lg">Filter</button>
            <a href="{{ route('admin.attendance.events') }}" class="text-sm text-indigo-600 hover:underline ml-auto">Scan Events →</a>
        </form>
        <form method="POST" action="{{ route('admin.attendance.reprocess') }}" class="mt-3 flex gap-2 items-center">
            @csrf
            <input type="date" name="date" value="{{ now()->toDateString() }}" class="rounded-lg border-slate-300 border text-sm px-3 py-1.5">
            <button class="text-xs border border-slate-300 px-3 py-1.5 rounded-lg">Re-run attendance evaluation for date</button>
        </form>
    </div>
    <table class="w-full text-sm">
        <thead><tr class="text-left text-xs text-slate-500 border-b border-slate-100"><th class="px-5 py-3">Date</th><th class="px-5 py-3">Employee</th><th class="px-5 py-3">Dept</th><th class="px-5 py-3">Status</th><th class="px-5 py-3">In</th><th class="px-5 py-3">Out</th><th class="px-5 py-3">Late</th><th class="px-5 py-3">Hours</th><th class="px-5 py-3"></th></tr></thead>
        <tbody>
        @forelse($records as $r)
            <tr class="border-b border-slate-50">
                <td class="px-5 py-3 font-medium">{{ $r->work_date->format('M d, Y') }} <span class="text-xs text-slate-400">{{ $r->work_date->format('D') }}</span></td>
                <td class="px-5 py-3"><div>{{ $r->employee->full_name }}</div><div class="text-xs text-slate-400">{{ $r->employee->employee_no }}</div></td>
                <td class="px-5 py-3 text-slate-500">{{ $r->employee->department?->name }}</td>
                <td class="px-5 py-3"><span class="px-2 py-0.5 rounded-full text-xs font-medium {{ in_array($r->status,['present','on_leave','holiday'])?'bg-emerald-50 text-emerald-700':(in_array($r->status,['late','undertime','half_day','missing_time_out'])?'bg-amber-50 text-amber-700':(in_array($r->status,['absent','rest_day'])?'bg-slate-100 text-slate-500':'bg-blue-50 text-blue-700')) }}">{{ str_replace('_',' ',ucwords($r->status)) }}</span></td>
                <td class="px-5 py-3">{{ $r->time_in ? substr($r->time_in,0,5) : '—' }}</td>
                <td class="px-5 py-3">{{ $r->time_out ? substr($r->time_out,0,5) : '—' }}</td>
                <td class="px-5 py-3">{{ $r->late_minutes }}m</td>
                <td class="px-5 py-3">{{ $r->working_hours }}h</td>
                <td class="px-5 py-3 text-right"><a href="{{ route('admin.attendance.show', $r) }}" class="text-indigo-600 text-xs font-medium">Details</a></td>
            </tr>
        @empty
            <tr><td colspan="9" class="px-5 py-8 text-center text-slate-400">No attendance records.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="p-4">{{ $records->links() }}</div>
</div>
@endsection
