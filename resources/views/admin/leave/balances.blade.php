@extends('layouts.app')
@section('title', 'Leave Balances')
@section('breadcrumb')<a href="{{ route('admin.leave.index') }}" class="text-sm text-slate-500 hover:underline">Leave</a><span class="text-sm text-slate-400 mx-1">/</span><span class="text-sm font-semibold text-slate-900">Balances</span>@endsection
@section('content')
<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-semibold">Leave Balances — {{ $year }}</h3>
            <form method="GET"><select name="year" onchange="this.form.submit()" class="rounded-lg border-slate-300 border text-sm px-3 py-2">@foreach($years as $y)<option value="{{ $y }}" @selected($year==$y)>{{ $y }}</option>@endforeach</select></form>
        </div>
        <table class="w-full text-sm">
            <thead><tr class="text-left text-xs text-slate-500 border-b border-slate-100"><th class="px-5 py-3">Employee</th><th class="px-5 py-3">Type</th><th class="px-5 py-3">Credits</th><th class="px-5 py-3">Used</th><th class="px-5 py-3">Remaining</th></tr></thead>
            <tbody>
            @forelse($balances as $b)
                <tr class="border-b border-slate-50">
                    <td class="px-5 py-3"><div class="font-medium">{{ $b->employee->full_name }}</div><div class="text-xs text-slate-400">{{ $b->employee->department?->name }}</div></td>
                    <td class="px-5 py-3">{{ $b->leaveType->name }}</td>
                    <td class="px-5 py-3">{{ $b->credits }}</td>
                    <td class="px-5 py-3">{{ $b->used }}</td>
                    <td class="px-5 py-3 font-semibold {{ $b->remainingAttribute < 0 ? 'text-red-600' : 'text-emerald-600' }}">{{ $b->remainingAttribute }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-5 py-8 text-center text-slate-400">No balances for {{ $year }}.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $balances->links() }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-5 h-fit">
        <h3 class="font-semibold mb-3">Adjust Balance</h3>
        <form method="POST" action="{{ route('admin.leave.balances.adjust') }}" class="space-y-3">
            @csrf
            <select name="employee_id" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2" required>
                <option value="">Employee…</option>
                @foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->full_name }} ({{ $e->employee_no }})</option>@endforeach
            </select>
            <select name="leave_type_id" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2" required>
                <option value="">Leave type…</option>
                @foreach($leaveTypes as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach
            </select>
            <input type="number" name="year" value="{{ $year }}" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2" required>
            <div class="grid grid-cols-2 gap-2">
                <input type="number" step="0.5" name="credits" placeholder="Credits" class="rounded-lg border-slate-300 border text-sm px-3 py-2" required>
                <input type="number" step="0.5" name="used" placeholder="Used" class="rounded-lg border-slate-300 border text-sm px-3 py-2">
            </div>
            <button class="w-full bg-indigo-600 text-white text-sm py-2 rounded-lg">Save Balance</button>
        </form>
    </div>
</div>
@endsection
