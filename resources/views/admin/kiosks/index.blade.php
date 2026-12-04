@extends('layouts.app')
@section('title', 'Kiosk Devices')
@section('breadcrumb')<span class="text-sm font-semibold text-slate-900">Kiosk Devices</span>@endsection
@section('content')
<div class="grid lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 h-fit">
        <h3 class="font-semibold mb-3">Register Kiosk</h3>
        <p class="text-xs text-slate-500 mb-3">Kiosks scan via <code class="bg-slate-100 px-1 rounded">/scanner?device_token=TOKEN</code> without login.</p>
        <form method="POST" action="{{ route('admin.kiosks.store') }}" class="space-y-3">@csrf
            <input name="name" placeholder="Device name (e.g. Main Entrance)" required class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2">
            <input name="location" placeholder="Location" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2">
            <button class="w-full bg-indigo-600 text-white text-sm py-2 rounded-lg">Register</button>
        </form>
    </div>
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200">
        <table class="w-full text-sm">
            <thead><tr class="text-left text-xs text-slate-500 border-b border-slate-100"><th class="px-5 py-3">Name</th><th class="px-5 py-3">Location</th><th class="px-5 py-3">Token</th><th class="px-5 py-3">Last Seen</th><th class="px-5 py-3">Status</th><th class="px-5 py-3"></th></tr></thead>
            <tbody>
            @forelse($devices as $d)
                <tr class="border-b border-slate-50">
                    <td class="px-5 py-3 font-medium">{{ $d->name }}</td>
                    <td class="px-5 py-3 text-slate-500">{{ $d->location ?? '—' }}</td>
                    <td class="px-5 py-3"><code class="text-xs bg-slate-100 px-1.5 py-0.5 rounded">{{ substr($d->device_token,0,12) }}…</code></td>
                    <td class="px-5 py-3 text-slate-500">{{ $d->last_seen_at?->diffForHumans() ?? 'Never' }}</td>
                    <td class="px-5 py-3"><span class="px-2 py-0.5 rounded-full text-xs {{ $d->is_active?'bg-emerald-50 text-emerald-700':'bg-slate-100 text-slate-500' }}">{{ $d->is_active?'Active':'Off' }}</span></td>
                    <td class="px-5 py-3 text-right">
                        @if($d->is_active)
                        <form method="POST" action="{{ route('admin.kiosks.destroy', $d) }}">@csrf<button class="text-xs text-red-600">Deactivate</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-5 py-8 text-center text-slate-400">No kiosk devices registered.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $devices->links() }}</div>
    </div>
</div>
@endsection
