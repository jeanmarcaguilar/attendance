@extends('layouts.app')
@section('title', 'Departments')
@section('breadcrumb')<span class="text-sm font-semibold text-slate-900">Departments</span>@endsection
@section('content')
<div class="bg-white rounded-xl border border-slate-200">
    <div class="p-5 border-b border-slate-100 flex justify-between items-center">
        <h3 class="font-semibold">Departments</h3>
        <a href="{{ route('admin.departments.create') }}" class="bg-indigo-600 text-white text-sm px-4 py-2 rounded-lg">+ New Department</a>
    </div>
    <table class="w-full text-sm">
        <thead><tr class="text-left text-xs text-slate-500 border-b border-slate-100"><th class="px-5 py-3">Name</th><th class="px-5 py-3">Code</th><th class="px-5 py-3">Manager</th><th class="px-5 py-3">Employees</th><th class="px-5 py-3">Status</th><th class="px-5 py-3"></th></tr></thead>
        <tbody>
        @forelse($departments as $d)
            <tr class="border-b border-slate-50">
                <td class="px-5 py-3 font-medium">{{ $d->name }}</td>
                <td class="px-5 py-3 text-slate-500">{{ $d->code ?? '—' }}</td>
                <td class="px-5 py-3">{{ $d->manager?->full_name ?? '—' }}</td>
                <td class="px-5 py-3">{{ $d->employees_count }}</td>
                <td class="px-5 py-3"><span class="px-2 py-0.5 rounded-full text-xs {{ $d->is_active?'bg-emerald-50 text-emerald-700':'bg-slate-100 text-slate-500' }}">{{ $d->is_active?'Active':'Inactive' }}</span></td>
                <td class="px-5 py-3 text-right space-x-2">
                    <a href="{{ route('admin.departments.edit', $d) }}" class="text-indigo-600 text-xs font-medium">Edit</a>
                    <form method="POST" action="{{ route('admin.departments.destroy', $d) }}" class="inline" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button class="text-red-600 text-xs">Delete</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-5 py-8 text-center text-slate-400">No departments.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="p-4">{{ $departments->links() }}</div>
</div>
@endsection
