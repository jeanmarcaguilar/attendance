@extends('layouts.app')
@section('title', 'Positions')
@section('breadcrumb')<span class="text-sm font-semibold text-slate-900">Positions</span>@endsection
@section('content')
<div class="bg-white rounded-xl border border-slate-200">
    <div class="p-5 border-b border-slate-100 flex justify-between items-center">
        <h3 class="font-semibold">Positions</h3>
        <a href="{{ route('admin.positions.create') }}" class="bg-indigo-600 text-white text-sm px-4 py-2 rounded-lg">+ New Position</a>
    </div>
    <table class="w-full text-sm">
        <thead><tr class="text-left text-xs text-slate-500 border-b border-slate-100"><th class="px-5 py-3">Title</th><th class="px-5 py-3">Code</th><th class="px-5 py-3">Employees</th><th class="px-5 py-3">Status</th><th class="px-5 py-3"></th></tr></thead>
        <tbody>
        @forelse($positions as $p)
            <tr class="border-b border-slate-50">
                <td class="px-5 py-3 font-medium">{{ $p->title }}</td>
                <td class="px-5 py-3 text-slate-500">{{ $p->code ?? '—' }}</td>
                <td class="px-5 py-3">{{ $p->employees_count }}</td>
                <td class="px-5 py-3"><span class="px-2 py-0.5 rounded-full text-xs {{ $p->is_active?'bg-emerald-50 text-emerald-700':'bg-slate-100 text-slate-500' }}">{{ $p->is_active?'Active':'Inactive' }}</span></td>
                <td class="px-5 py-3 text-right space-x-2">
                    <a href="{{ route('admin.positions.edit', $p) }}" class="text-indigo-600 text-xs font-medium">Edit</a>
                    <form method="POST" action="{{ route('admin.positions.destroy', $p) }}" class="inline" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button class="text-red-600 text-xs">Delete</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-5 py-8 text-center text-slate-400">No positions.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="p-4">{{ $positions->links() }}</div>
</div>
@endsection
