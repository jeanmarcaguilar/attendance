@extends('layouts.app')
@section('title', $department->exists ? 'Edit Department' : 'New Department')
@section('content')
<form method="POST" action="{{ $department->exists ? route('admin.departments.update', $department) : route('admin.departments.store') }}" class="max-w-2xl bg-white rounded-xl border border-slate-200 p-6 space-y-4">
    @csrf @if($department->exists) @method('PUT') @endif
    <div><label class="block text-sm font-medium mb-1">Name *</label><input name="name" value="{{ old('name', $department->name) }}" required class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
    <div class="grid grid-cols-2 gap-4">
        <div><label class="block text-sm font-medium mb-1">Code</label><input name="code" value="{{ old('code', $department->code) }}" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
        <div><label class="block text-sm font-medium mb-1">Manager</label>
            <select name="manager_id" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"><option value="">—</option>@foreach($managers as $m)<option value="{{ $m->id }}" @selected(old('manager_id',$department->manager_id)==$m->id)>{{ $m->full_name }}</option>@endforeach</select></div>
    </div>
    <div><label class="block text-sm font-medium mb-1">Description</label><textarea name="description" rows="2" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2">{{ old('description', $department->description) }}</textarea></div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $department->is_active ?? true)) class="rounded"> Active</label>
    <div class="flex gap-3"><button class="bg-indigo-600 text-white px-5 py-2 rounded-lg text-sm font-semibold">Save</button><a href="{{ route('admin.departments.index') }}" class="border border-slate-300 px-5 py-2 rounded-lg text-sm">Cancel</a></div>
</form>
@endsection
