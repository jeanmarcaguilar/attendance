@extends('layouts.app')
@section('title', 'Notifications')
@section('breadcrumb')<span class="text-sm font-semibold text-slate-900">Notifications</span>@endsection
@section('content')
<div class="max-w-3xl mx-auto bg-white rounded-xl border border-slate-200">
    <div class="p-4 border-b border-slate-100 flex justify-between items-center">
        <h3 class="font-semibold">All Notifications</h3>
        <form method="POST" action="{{ route('notifications.readAll') }}">@csrf<button class="text-xs text-indigo-600">Mark all read</button></form>
    </div>
    <div class="divide-y divide-slate-50">
        @forelse($notifications as $n)
            <div class="p-4 flex gap-3 {{ $n->read_at ? '' : 'bg-indigo-50/40' }}">
                <div class="mt-1"><i data-lucide="bell" class="w-4 h-4 {{ $n->read_at ? 'text-slate-300' : 'text-indigo-600' }}"></i></div>
                <div class="flex-1">
                    <div class="text-sm {{ $n->read_at ? 'text-slate-600' : 'font-medium text-slate-900' }}">{{ $n->data['message'] ?? $n->data['title'] ?? 'Notification' }}</div>
                    <div class="text-xs text-slate-400">{{ $n->created_at->diffForHumans() }}</div>
                </div>
                @if(!$n->read_at)
                    <form method="POST" action="{{ route('notifications.read', $n->id) }}">@csrf<button class="text-xs text-indigo-600">Mark read</button></form>
                @endif
            </div>
        @empty
            <p class="p-8 text-center text-sm text-slate-400">No notifications.</p>
        @endforelse
    </div>
    <div class="p-4">{{ $notifications->links() }}</div>
</div>
@endsection
