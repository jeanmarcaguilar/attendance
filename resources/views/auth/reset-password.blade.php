@extends('layouts.app')
@section('title', 'Set New Password')
@section('content')
<div class="min-h-[80vh] flex items-center justify-center">
    <div class="w-full max-w-md bg-white rounded-2xl border border-slate-200 shadow-sm p-8">
        <h1 class="text-xl font-bold mb-4">Set New Password</h1>
        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <input type="hidden" name="email" value="{{ $email }}">
            <div>
                <label class="block text-sm font-medium mb-1">New password</label>
                <input type="password" name="password" required class="w-full rounded-lg border-slate-300 border px-3 py-2.5 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Confirm password</label>
                <input type="password" name="password_confirmation" required class="w-full rounded-lg border-slate-300 border px-3 py-2.5 text-sm">
            </div>
            <button class="w-full bg-indigo-600 text-white font-semibold py-2.5 rounded-lg text-sm">Reset password</button>
        </form>
    </div>
</div>
@endsection
