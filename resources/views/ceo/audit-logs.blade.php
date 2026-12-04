@extends('layouts.app')
@section('title', 'Audit Logs')
@section('breadcrumb')<span class="text-sm font-semibold text-slate-900">Audit Logs</span>@endsection
@section('content')
<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm">
        <thead><tr class="text-left text-xs text-slate-500 border-b border-slate-100"><th class="px-5 py-3">Time</th><th class="px-5 py-3">User</th><th class="px-5 py-3">Action</th><th class="px-5 py-3">Record</th><th class="px-5 py-3">IP</th></tr></thead>
        <tbody>
        @forelse($logs as $log)
            <tr class="border-b border-slate-50">
                <td class="px-5 py-3 text-slate-500 whitespace-nowrap">{{ $log->created_at->format('M d, Y h:i:s A') }}</td>
                <td class="px-5 py-3 font-medium">{{ $log->user?->name ?? 'System' }}</td>
                <td class="px-5 py-3"><span class="px-2 py-0.5 rounded-full text-xs bg-slate-100">{{ $log->action }}</span></td>
                <td class="px-5 py-3 text-slate-500 text-xs">{{ class_basename($log->auditable_type ?? '—') }}{{ $log->auditable_id ? ' #'.$log->auditable_id : '' }}</td>
                <td class="px-5 py-3 text-slate-400 text-xs">{{ $log->ip_address }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="px-5 py-8 text-center text-slate-400">No audit logs.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="p-4">{{ $logs->links() }}</div>
</div>
@endsection
