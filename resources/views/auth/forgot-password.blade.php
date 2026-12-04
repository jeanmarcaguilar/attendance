@extends('layouts.app')
@section('title', 'Reset Password')
@section('content')
<div class="min-h-[80vh] flex items-center justify-center">
    <div class="w-full max-w-md bg-white rounded-2xl border border-slate-200 shadow-sm p-8">
        <h1 class="text-xl font-bold mb-4">Reset Password</h1>
        @if(session('status'))<div class="mb-4 text-sm text-emerald-700 bg-emerald-50 rounded-lg p-3">{{ session('status') }}</div>@endif
        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium mb-1">Email</label>
                <input type="email" name="email" required class="w-full rounded-lg border-slate-300 border px-3 py-2.5 text-sm">
            </div>
            <button class="w-full bg-indigo-600 text-white font-semibold py-2.5 rounded-lg text-sm">Send reset link</button>
        </form>
        <a href="{{ route('login') }}" class="block mt-4 text-sm text-indigo-600 text-center">Back to login</a>
    </div>
</div>
@endsection
