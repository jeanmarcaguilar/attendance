@extends('layouts.app')
@section('title', $holiday->exists ? 'Edit Holiday' : 'Add Holiday')
@section('content')
<form method="POST" action="{{ $holiday->exists ? route('admin.holidays.update', $holiday) : route('admin.holidays.store') }}" class="max-w-2xl bg-white rounded-xl border border-slate-200 p-6 space-y-4">
    @csrf @if($holiday->exists) @method('PUT') @endif
    <div><label class="block text-sm font-medium mb-1">Name *</label><input name="name" value="{{ old('name', $holiday->name) }}" required class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
    <div class="grid grid-cols-2 gap-4">
        <div><label class="block text-sm font-medium mb-1">Date *</label><input type="date" name="date" value="{{ old('date', $holiday->date?->toDateString()) }}" required class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
        <div><label class="block text-sm font-medium mb-1">Type *</label>
            <select name="type" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2">@foreach(['regular','special','company','custom'] as $t)<option value="{{ $t }}" @selected(old('type',$holiday->type??'regular')===$t)>{{ ucfirst($t) }}</option>@endforeach</select></div>
    </div>
    <div class="flex gap-6">
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_recurring" value="1" @checked(old('is_recurring', $holiday->is_recurring)) class="rounded"> Recurs yearly</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_paid" value="1" @checked(old('is_paid', $holiday->is_paid ?? true)) class="rounded"> Paid holiday</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $holiday->is_active ?? true)) class="rounded"> Active</label>
    </div>
    <div class="flex gap-3"><button class="bg-indigo-600 text-white px-5 py-2 rounded-lg text-sm font-semibold">Save</button><a href="{{ route('admin.holidays.index') }}" class="border border-slate-300 px-5 py-2 rounded-lg text-sm">Cancel</a></div>
</form>
@endsection
