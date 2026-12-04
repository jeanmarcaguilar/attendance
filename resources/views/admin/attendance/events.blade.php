@extends('layouts.app')
@section('title', 'Scan Events')
@section('breadcrumb')<a href="{{ route('admin.attendance.index') }}" class="text-sm text-slate-500 hover:underline">Attendance</a><span class="text-sm text-slate-400 mx-1">/</span><span class="text-sm font-semibold text-slate-900">Scan Events</span>@endsection
@section('content')
<div class="bg-white rounded-xl border border-slate-200">
    <div class="p-5 border-b border-slate-100"><form method="GET"><input type="date" name="date" value="{{ request('date') }}" class="rounded-lg border-slate-300 border text-sm px-3 py-2"><button class="ml-2 bg-slate-800 text-white text-sm px-4 py-2 rounded-lg">Filter</button></form></div>
    <table class="w-full text-sm">
        <thead><tr class="text-left text-xs text-slate-500 border-b border-slate-100"><th class="px-5 py-3">Time</th><th class="px-5 py-3">Employee</th><th class="px-5 py-3">Dept</th><th class="px-5 py-3">Event</th><th class="px-5 py-3">IP</th></tr></thead>
        <tbody>
        @forelse($events as $ev)
            <tr class="border-b border-slate-50">
                <td class="px-5 py-3">{{ $ev->scanned_at->format('M d, h:i:s A') }}</td>
                <td class="px-5 py-3 font-medium">{{ $ev->employee->full_name }}</td>
                <td class="px-5 py-3 text-slate-500">{{ $ev->employee->department?->name }}</td>
                <td class="px-5 py-3"><span class="px-2 py-0.5 rounded-full text-xs {{ $ev->event_type==='time_in'?'bg-emerald-50 text-emerald-700':'bg-blue-50 text-blue-700' }}">{{ str_replace('_',' ',$ev->event_type) }}</span></td>
                <td class="px-5 py-3 text-slate-400">{{ $ev->ip_address }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-5 py-8 text-center text-slate-400">No scan events.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="p-4">{{ $events->links() }}</div>
</div>
@endsection
