@extends('layouts.app')
@section('title', 'New Payroll Period')
@section('breadcrumb')<a href="{{ route('admin.payroll.index') }}" class="text-sm text-slate-500 hover:underline">Payroll</a><span class="text-sm text-slate-400 mx-1">/</span><span class="text-sm font-semibold text-slate-900">New Period</span>@endsection
@section('content')
<form method="POST" action="{{ route('admin.payroll.store') }}" class="max-w-xl bg-white rounded-xl border border-slate-200 p-6 space-y-4">
    @csrf
    <div><label class="block text-sm font-medium mb-1">Period Name *</label><input name="name" value="{{ old('name', 'Payroll '.now()->format('F Y')) }}" required class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2" placeholder="e.g. Payroll December 2026"></div>
    <div class="grid grid-cols-2 gap-4">
        <div><label class="block text-sm font-medium mb-1">Start Date *</label><input type="date" name="start_date" required class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
        <div><label class="block text-sm font-medium mb-1">End Date *</label><input type="date" name="end_date" required class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
    </div>
    <p class="text-xs text-slate-500">After creating, open the period and click <strong>Generate Payroll</strong> to compute all employees from verified attendance.</p>
    <div class="flex gap-3"><button class="bg-indigo-600 text-white px-5 py-2 rounded-lg text-sm font-semibold">Create Period</button><a href="{{ route('admin.payroll.index') }}" class="border border-slate-300 px-5 py-2 rounded-lg text-sm">Cancel</a></div>
</form>
@endsection
