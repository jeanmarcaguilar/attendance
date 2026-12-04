@extends('layouts.app')
@section('title', 'Employees')
@section('breadcrumb')<span class="text-sm font-semibold text-slate-900">Employees</span>@endsection
@section('content')
<div class="bg-white rounded-xl border border-slate-200">
    <div class="p-5 border-b border-slate-100 flex flex-wrap items-center gap-3">
        <form method="GET" class="flex flex-wrap gap-2 flex-1">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name, ID, email…" class="rounded-lg border-slate-300 border text-sm px-3 py-2 w-56">
            <select name="department_id" class="rounded-lg border-slate-300 border text-sm px-3 py-2">
                <option value="">All Departments</option>
                @foreach($departments as $d)<option value="{{ $d->id }}" @selected(request('department_id')==$d->id)>{{ $d->name }}</option>@endforeach
            </select>
            <select name="position_id" class="rounded-lg border-slate-300 border text-sm px-3 py-2">
                <option value="">All Positions</option>
                @foreach($positions as $p)<option value="{{ $p->id }}" @selected(request('position_id')==$p->id)>{{ $p->title }}</option>@endforeach
            </select>
            <select name="status" class="rounded-lg border-slate-300 border text-sm px-3 py-2">
                <option value="">All Status</option>
                @foreach(['active','inactive','resigned','terminated'] as $s)<option value="{{ $s }}" @selected(request('status')===$s)>{{ ucfirst($s) }}</option>@endforeach
            </select>
            <button class="bg-slate-800 text-white text-sm px-4 py-2 rounded-lg">Filter</button>
        </form>
        <a href="{{ route('admin.employees.create') }}" class="bg-indigo-600 text-white text-sm px-4 py-2 rounded-lg hover:bg-indigo-700">+ New Employee</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="text-left text-xs text-slate-500 border-b border-slate-100">
                <th class="px-5 py-3 font-medium">Employee</th><th class="px-5 py-3 font-medium">Department</th><th class="px-5 py-3 font-medium">Position</th><th class="px-5 py-3 font-medium">Type</th><th class="px-5 py-3 font-medium">Salary</th><th class="px-5 py-3 font-medium">Status</th><th class="px-5 py-3 font-medium">QR</th><th class="px-5 py-3"></th>
            </tr></thead>
            <tbody>
            @forelse($employees as $e)
                <tr class="border-b border-slate-50 hover:bg-slate-50">
                    <td class="px-5 py-3"><div class="font-medium">{{ $e->full_name }}</div><div class="text-xs text-slate-400">{{ $e->employee_no }} · {{ $e->email }}</div></td>
                    <td class="px-5 py-3 text-slate-600">{{ $e->department?->name ?? '—' }}</td>
                    <td class="px-5 py-3 text-slate-600">{{ $e->position?->title ?? '—' }}</td>
                    <td class="px-5 py-3 text-slate-600">{{ ucfirst(str_replace('_',' ',$e->employment_type)) }}</td>
                    <td class="px-5 py-3 text-slate-600">₱{{ number_format($e->salary_rate) }}<span class="text-xs text-slate-400">/{{ $e->salary_type }}</span></td>
                    <td class="px-5 py-3"><span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $e->employment_status==='active'?'bg-emerald-50 text-emerald-700':'bg-slate-100 text-slate-500' }}">{{ ucfirst($e->employment_status) }}</span></td>
                    <td class="px-5 py-3">@if($e->activeQrCode)<span class="text-emerald-600 text-xs font-medium">Active</span>@else<span class="text-slate-400 text-xs">None</span>@endif</td>
                    <td class="px-5 py-3 text-right"><a href="{{ route('admin.employees.show', $e) }}" class="text-indigo-600 text-xs font-medium hover:underline">View</a></td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-5 py-10 text-center text-slate-400">No employees found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-slate-100">{{ $employees->links() }}</div>
</div>
@endsection
