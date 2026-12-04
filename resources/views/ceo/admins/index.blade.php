@extends('layouts.app')
@section('title', 'Admin Accounts')
@section('breadcrumb')<span class="text-sm font-semibold text-slate-900">Admin Accounts</span>@endsection
@section('content')
<div class="grid lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 h-fit">
        <h3 class="font-semibold mb-3">Create Admin Account</h3>
        <form method="POST" action="{{ route('ceo.admins.store') }}" class="space-y-3">@csrf
            <input name="name" placeholder="Full name" required class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2">
            <input type="email" name="email" placeholder="Email" required class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2">
            <input type="password" name="password" placeholder="Password (min 10)" required class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2">
            <input type="password" name="password_confirmation" placeholder="Confirm password" required class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2">
            <button class="w-full bg-indigo-600 text-white text-sm py-2 rounded-lg">Create Admin</button>
        </form>
        <p class="text-xs text-slate-400 mt-3">CEO accounts cannot be created here — use <code>php artisan app:create-ceo</code>.</p>
    </div>
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200">
        <table class="w-full text-sm">
            <thead><tr class="text-left text-xs text-slate-500 border-b border-slate-100"><th class="px-5 py-3">Name</th><th class="px-5 py-3">Email</th><th class="px-5 py-3">Role</th><th class="px-5 py-3">Status</th><th class="px-5 py-3">Last Login</th><th class="px-5 py-3"></th></tr></thead>
            <tbody>
            @forelse($admins as $a)
                <tr class="border-b border-slate-50">
                    <td class="px-5 py-3 font-medium">{{ $a->name }}</td>
                    <td class="px-5 py-3 text-slate-500">{{ $a->email }}</td>
                    <td class="px-5 py-3"><span class="px-2 py-0.5 rounded-full text-xs bg-indigo-50 text-indigo-700">{{ $a->roles->pluck('name')->implode(', ') }}</span></td>
                    <td class="px-5 py-3"><span class="px-2 py-0.5 rounded-full text-xs {{ $a->is_active?'bg-emerald-50 text-emerald-700':'bg-red-50 text-red-700' }}">{{ $a->is_active?'Active':'Suspended' }}</span></td>
                    <td class="px-5 py-3 text-slate-400 text-xs">{{ $a->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                    <td class="px-5 py-3 text-right space-x-2">
                        @if(!$a->hasRole('ceo') && $a->id !== auth()->id())
                            <form method="POST" action="{{ route('ceo.admins.toggle', $a) }}" class="inline">@csrf<button class="text-xs {{ $a->is_active?'text-red-600':'text-emerald-600' }}">{{ $a->is_active?'Suspend':'Activate' }}</button></form>
                            <form method="POST" action="{{ route('ceo.admins.resetPassword', $a) }}" class="inline-flex gap-1 items-center" x-data="{open:false}">@csrf
                                <span x-show="!open"><button type="button" @click="open=true" class="text-xs text-indigo-600">Reset PW</button></span>
                                <span x-show="open" class="flex gap-1">
                                    <input type="password" name="password" required minlength="10" placeholder="New pw" class="text-xs border rounded px-1.5 py-1 w-24">
                                    <input type="password" name="password_confirmation" required placeholder="Confirm" class="text-xs border rounded px-1.5 py-1 w-24">
                                    <button class="text-xs bg-indigo-600 text-white px-2 py-1 rounded">Set</button>
                                </span>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-5 py-8 text-center text-slate-400">No admin accounts.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $admins->links() }}</div>
    </div>
</div>
@endsection
