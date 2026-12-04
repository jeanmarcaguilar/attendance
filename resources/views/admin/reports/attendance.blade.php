@extends('layouts.app')
@section('title', 'Attendance Report')
@section('breadcrumb')<a href="{{ route('admin.reports.index') }}" class="text-sm text-slate-500 hover:underline">Reports</a><span class="text-sm text-slate-400 mx-1">/</span><span class="text-sm font-semibold text-slate-900">Attendance</span>@endsection
@section('content')
<div class="bg-white rounded-xl border border-slate-200">
    <div class="p-5 border-b border-slate-100">
        <form method="GET" class="flex flex-wrap gap-2 items-center">
            <input type="date" name="start_date" value="{{ $start }}" class="rounded-lg border-slate-300 border text-sm px-3 py-2">
            <span class="text-slate-400">to</span>
            <input type="date" name="end_date" value="{{ $end }}" class="rounded-lg border-slate-300 border text-sm px-3 py-2">
            <select name="department_id" class="rounded-lg border-slate-300 border text-sm px-3 py-2"><option value="">All depts</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected(request('department_id')==$d->id)>{{ $d->name }}</option>@endforeach</select>
            <select name="employee_id" class="rounded-lg border-slate-300 border text-sm px-3 py-2"><option value="">All employees</option>@foreach($employees as $e)<option value="{{ $e->id }}" @selected(request('employee_id')==$e->id)>{{ $e->full_name }}</option>@endforeach</select>
            <select name="status" class="rounded-lg border-slate-300 border text-sm px-3 py-2"><option value="">All statuses</option>@foreach(\App\Models\AttendanceRecord::STATUSES as $s)<option value="{{ $s }}" @selected(request('status')===$s)>{{ str_replace('_',' ',ucwords($s)) }}</option>@endforeach</select>
            <button class="bg-slate-800 text-white text-sm px-4 py-2 rounded-lg">Apply</button>
            <a href="{{ route('admin.reports.attendance.export', request()->query()) }}" class="ml-auto text-sm text-emerald-600 hover:underline">⬇ Export Excel</a>
        </form>
    </div>
    <table class="w-full text-sm">
        <thead><tr class="text-left text-xs text-slate-500 border-b border-slate-100"><th class="px-5 py-3">Date</th><th class="px-5 py-3">Employee</th><th class="px-5 py-3">Dept</th><th class="px-5 py-3">Status</th><th class="px-5 py-3">In</th><th class="px-5 py-3">Out</th><th class="px-5 py-3">Late</th><th class="px-5 py-3">Hrs</th></tr></thead>
        <tbody>
        @forelse($records as $r)
            <tr class="border-b border-slate-50">
                <td class="px-5 py-3">{{ $r->work_date->format('M d, Y') }}</td>
                <td class="px-5 py-3 font-medium">{{ $r->employee->full_name }}</td>
                <td class="px-5 py-3 text-slate-500">{{ $r->employee->department?->name }}</td>
                <td class="px-5 py-3"><span class="px-2 py-0.5 rounded-full text-xs bg-slate-100">{{ str_replace('_',' ',ucwords($r->status)) }}</span></td>
                <td class="px-5 py-3">{{ $r->time_in ? substr($r->time_in,0,5) : '—' }}</td>
                <td class="px-5 py-3">{{ $r->time_out ? substr($r->time_out,0,5) : '—' }}</td>
                <td class="px-5 py-3">{{ $r->late_minutes }}m</td>
                <td class="px-5 py-3">{{ $r->working_hours }}h</td>
            </tr>
        @empty
            <tr><td colspan="8" class="px-5 py-8 text-center text-slate-400">No records in range.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="p-4">{{ $records->links() }}</div>
</div>
@endsection
