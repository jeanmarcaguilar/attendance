@extends('layouts.app')
@section('title', 'My Overtime')
@section('breadcrumb')<span class="text-sm font-semibold text-slate-900">My Overtime</span>@endsection
@section('content')
<div class="grid lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 h-fit">
        <h3 class="font-semibold mb-4">Request Overtime</h3>
        <form method="POST" action="{{ route('employee.overtime.store') }}" class="space-y-3">@csrf
            <div><label class="text-xs text-slate-500">Date</label><input type="date" name="work_date" required class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
            <div class="grid grid-cols-2 gap-2">
                <div><label class="text-xs text-slate-500">From</label><input type="time" name="start_time" required class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
                <div><label class="text-xs text-slate-500">To</label><input type="time" name="end_time" required class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
            </div>
            <div><label class="text-xs text-slate-500">Reason</label><textarea name="reason" rows="3" required minlength="10" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2" placeholder="Why overtime is needed…"></textarea></div>
            <p class="text-xs text-slate-400">Only verified OT is included in payroll.</p>
            <button class="w-full bg-indigo-600 text-white text-sm py-2 rounded-lg">Submit Request</button>
        </form>
    </div>
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200">
        <div class="p-5 border-b border-slate-100"><h3 class="font-semibold">My Overtime Requests</h3></div>
        <table class="w-full text-sm">
            <thead><tr class="text-left text-xs text-slate-500 border-b border-slate-100"><th class="px-5 py-3">Date</th><th class="px-5 py-3">Time</th><th class="px-5 py-3">Hours</th><th class="px-5 py-3">Status</th><th class="px-5 py-3">Remarks</th></tr></thead>
            <tbody>
            @forelse($requests as $r)
                <tr class="border-b border-slate-50">
                    <td class="px-5 py-3">{{ $r->work_date->format('M d, Y') }}</td>
                    <td class="px-5 py-3 text-slate-500">{{ substr($r->start_time,0,5) }}–{{ substr($r->end_time,0,5) }}</td>
                    <td class="px-5 py-3 font-medium">{{ $r->hours }}h</td>
                    <td class="px-5 py-3"><span class="px-2 py-0.5 rounded-full text-xs {{ $r->status==='verified'?'bg-emerald-50 text-emerald-700':($r->status==='approved'?'bg-blue-50 text-blue-700':($r->status==='rejected'?'bg-red-50 text-red-700':'bg-amber-50 text-amber-700')) }}">{{ ucfirst($r->status) }}</span></td>
                    <td class="px-5 py-3 text-slate-400 text-xs">{{ $r->remarks }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-5 py-8 text-center text-slate-400">No overtime requests.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="p-4">{{ $requests->links() }}</div>
    </div>
</div>
@endsection
