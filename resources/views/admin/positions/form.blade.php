@extends('layouts.app')
@section('title', $position->exists ? 'Edit Position' : 'New Position')
@section('content')
<form method="POST" action="{{ $position->exists ? route('admin.positions.update', $position) : route('admin.positions.store') }}" class="max-w-2xl bg-white rounded-xl border border-slate-200 p-6 space-y-4">
    @csrf @if($position->exists) @method('PUT') @endif
    <div><label class="block text-sm font-medium mb-1">Title *</label><input name="title" value="{{ old('title', $position->title) }}" required class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
    <div><label class="block text-sm font-medium mb-1">Code</label><input name="code" value="{{ old('code', $position->code) }}" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
    <div><label class="block text-sm font-medium mb-1">Description</label><textarea name="description" rows="2" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2">{{ old('description', $position->description) }}</textarea></div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $position->is_active ?? true)) class="rounded"> Active</label>
    <div class="flex gap-3"><button class="bg-indigo-600 text-white px-5 py-2 rounded-lg text-sm font-semibold">Save</button><a href="{{ route('admin.positions.index') }}" class="border border-slate-300 px-5 py-2 rounded-lg text-sm">Cancel</a></div>
</form>
@endsection
