@extends('layouts.app')
@section('title', $employee->full_name)
@section('breadcrumb')<a href="{{ route('admin.employees.index') }}" class="text-sm text-slate-500 hover:underline">Employees</a><span class="text-sm text-slate-400 mx-1">/</span><span class="text-sm font-semibold text-slate-900">{{ $employee->full_name }}</span>@endsection
@section('content')
<div class="grid lg:grid-cols-3 gap-6">
    <div class="space-y-6">
        <div class="bg-white rounded-xl border border-slate-200 p-6 text-center">
            <div class="w-20 h-20 rounded-full bg-indigo-100 text-indigo-700 font-bold text-2xl flex items-center justify-center mx-auto mb-3">{{ $employee->initials }}</div>
            <h2 class="font-bold text-lg">{{ $employee->full_name }}</h2>
            <div class="text-sm text-slate-500">{{ $employee->employee_no }}</div>
            @if($employee->activeQrCode)
                <img src="{{ route('qr.image', $employee) }}" class="w-36 h-36 mx-auto mt-4 rounded-lg border border-slate-200">
            @endif
            <div class="flex justify-center gap-2 mt-4">
                <a href="{{ route('admin.employees.edit', $employee) }}" class="text-xs bg-indigo-600 text-white px-3 py-1.5 rounded-lg">Edit</a>
                <a href="{{ route('admin.employees.idcard', $employee) }}" class="text-xs border border-slate-300 px-3 py-1.5 rounded-lg">ID Card</a>
                <form method="POST" action="{{ route('admin.employees.qr.generate', $employee) }}">@csrf
                    <button class="text-xs border border-slate-300 px-3 py-1.5 rounded-lg">Regenerate QR</button>
                </form>
            </div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h3 class="font-semibold text-sm text-slate-900 mb-3">Details</h3>
            <dl class="text-sm space-y-2">
                <div class="flex justify-between"><dt class="text-slate-500">Department</dt><dd>{{ $employee->department?->name ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Position</dt><dd>{{ $employee->position?->title ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Schedule</dt><dd>{{ $employee->workSchedule?->name ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Hire Date</dt><dd>{{ $employee->hire_date?->format('M d, Y') ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Email</dt><dd>{{ $employee->email ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Phone</dt><dd>{{ $employee->phone ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Account</dt><dd>{{ $employee->user ? ($employee->user->is_active?'Active':'Inactive') : 'None' }}</dd></div>
            </dl>
        </div>
    </div>
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5">
        <h3 class="font-semibold text-slate-900 mb-4">Schedule History</h3>
        <table class="w-full text-sm">
            <thead><tr class="text-left text-xs text-slate-500 border-b"><th class="pb-2">Schedule</th><th class="pb-2">From</th><th class="pb-2">To</th></tr></thead>
            <tbody>
            @forelse($employee->scheduleAssignments->sortByDesc('effective_from') as $a)
                <tr class="border-b border-slate-50"><td class="py-2">{{ $a->workSchedule?->name }}</td><td>{{ $a->effective_from->format('M d, Y') }}</td><td>{{ $a->effective_to?->format('M d, Y') ?? 'Current' }}</td></tr>
            @empty
                <tr><td colspan="3" class="py-4 text-slate-400">{{ $employee->workSchedule?->name ?? 'No schedule' }} (default)</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="mt-6 pt-4 border-t border-slate-100">
            <form method="POST" action="{{ route('admin.employees.destroy', $employee) }}" onsubmit="return confirm('Deactivate/remove this employee? Historical records are preserved.')">
                @csrf @method('DELETE')
                <button class="text-sm text-red-600 hover:underline">Deactivate / Remove Employee</button>
            </form>
        </div>
    </div>
</div>
@endsection
