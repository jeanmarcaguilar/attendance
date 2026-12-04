@extends('layouts.app')
@section('title', 'Holidays')
@section('breadcrumb')<span class="text-sm font-semibold text-slate-900">Holidays</span>@endsection
@section('content')
<div class="bg-white rounded-xl border border-slate-200">
    <div class="p-5 border-b border-slate-100 flex justify-between items-center flex-wrap gap-3">
        <h3 class="font-semibold">Holiday Calendar</h3>
        <div class="flex gap-2 items-center">
            <form method="GET"><select name="year" onchange="this.form.submit()" class="rounded-lg border-slate-300 border text-sm px-3 py-2">
                <option value="">All years</option>
                @foreach($years as $y)<option value="{{ $y }}" @selected(request('year')==$y)>{{ $y }}</option>@endforeach
            </select></form>
            <a href="{{ route('admin.holidays.create') }}" class="bg-indigo-600 text-white text-sm px-4 py-2 rounded-lg">+ Add Holiday</a>
        </div>
    </div>
    <table class="w-full text-sm">
        <thead><tr class="text-left text-xs text-slate-500 border-b border-slate-100"><th class="px-5 py-3">Date</th><th class="px-5 py-3">Name</th><th class="px-5 py-3">Type</th><th class="px-5 py-3">Paid</th><th class="px-5 py-3">Recurring</th><th class="px-5 py-3">Status</th><th class="px-5 py-3"></th></tr></thead>
        <tbody>
        @forelse($holidays as $h)
            <tr class="border-b border-slate-50">
                <td class="px-5 py-3 font-medium">{{ $h->date->format('M d, Y') }} <span class="text-xs text-slate-400">({{ $h->date->format('D') }})</span></td>
                <td class="px-5 py-3">{{ $h->name }}</td>
                <td class="px-5 py-3"><span class="px-2 py-0.5 rounded-full text-xs bg-blue-50 text-blue-700">{{ ucfirst($h->type) }}</span></td>
                <td class="px-5 py-3">{{ $h->is_paid ? 'Yes' : 'No' }}</td>
                <td class="px-5 py-3">{{ $h->is_recurring ? 'Yes' : 'No' }}</td>
                <td class="px-5 py-3"><span class="px-2 py-0.5 rounded-full text-xs {{ $h->is_active?'bg-emerald-50 text-emerald-700':'bg-slate-100 text-slate-500' }}">{{ $h->is_active?'Active':'Inactive' }}</span></td>
                <td class="px-5 py-3 text-right space-x-2">
                    <a href="{{ route('admin.holidays.edit', $h) }}" class="text-indigo-600 text-xs font-medium">Edit</a>
                    <form method="POST" action="{{ route('admin.holidays.destroy', $h) }}" class="inline" onsubmit="return confirm('Remove?')">@csrf @method('DELETE')<button class="text-red-600 text-xs">Delete</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-5 py-8 text-center text-slate-400">No holidays.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="p-4">{{ $holidays->links() }}</div>
</div>
@endsection
