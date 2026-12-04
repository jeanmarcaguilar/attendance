@extends('layouts.app')
@section('title', 'My Leave')
@section('breadcrumb')<span class="text-sm font-semibold text-slate-900">My Leave</span>@endsection
@section('content')
<div class="grid lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 h-fit">
        <h3 class="font-semibold mb-4">Request Leave</h3>
        <form method="POST" action="{{ route('employee.leave.store') }}" enctype="multipart/form-data" class="space-y-3">@csrf
            <select name="leave_type_id" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2" required>
                <option value="">Leave type…</option>
                @foreach($leaveTypes as $t)<option value="{{ $t->id }}">{{ $t->name }} ({{ (float)$t->annual_credits }} days/yr){{ $t->requires_approval_ceo ? ' · CEO approval' : '' }}</option>@endforeach
            </select>
            <div class="grid grid-cols-2 gap-2">
                <div><label class="text-xs text-slate-500">From</label><input type="date" name="start_date" required class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
                <div><label class="text-xs text-slate-500">To</label><input type="date" name="end_date" required class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
            </div>
            <div><label class="text-xs text-slate-500">Reason (min 10 chars)</label><textarea name="reason" rows="3" required minlength="10" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2" placeholder="Reason for leave…"></textarea></div>
            <div><label class="text-xs text-slate-500">Attachment (if required)</label><input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-sm"></div>
            <button class="w-full bg-indigo-600 text-white text-sm py-2 rounded-lg">Submit Request</button>
        </form>
    </div>
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h3 class="font-semibold mb-3">Leave Balances — {{ now()->year }}</h3>
            <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                @forelse($balances as $b)
                    <div class="border border-slate-200 rounded-lg p-3">
                        <div class="text-xs text-slate-500">{{ $b->leaveType->name }}</div>
                        <div class="text-lg font-bold {{ $b->remainingAttribute < 0 ? 'text-red-600' : 'text-emerald-600' }}">{{ $b->remainingAttribute }}</div>
                        <div class="text-[11px] text-slate-400">of {{ (float)$b->credits }} days (used {{ (float)$b->used }})</div>
                    </div>
                @empty
                    <p class="text-sm text-slate-400">No balances configured for this year.</p>
                @endforelse
            </div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200">
            <div class="p-5 border-b border-slate-100"><h3 class="font-semibold">My Requests</h3></div>
            <table class="w-full text-sm">
                <thead><tr class="text-left text-xs text-slate-500 border-b border-slate-100"><th class="px-5 py-3">Type</th><th class="px-5 py-3">Dates</th><th class="px-5 py-3">Days</th><th class="px-5 py-3">Status</th><th class="px-5 py-3"></th></tr></thead>
                <tbody>
                @forelse($requests as $r)
                    <tr class="border-b border-slate-50">
                        <td class="px-5 py-3 font-medium">{{ $r->leaveType->name }}</td>
                        <td class="px-5 py-3 text-slate-500">{{ $r->start_date->format('M d') }} – {{ $r->end_date->format('M d, Y') }}</td>
                        <td class="px-5 py-3">{{ $r->days }}</td>
                        <td class="px-5 py-3"><span class="px-2 py-0.5 rounded-full text-xs {{ $r->status==='approved'?'bg-emerald-50 text-emerald-700':($r->status==='rejected'?'bg-red-50 text-red-700':'bg-amber-50 text-amber-700') }}">{{ ucfirst($r->status) }}</span>
                            @if($r->remarks)<div class="text-xs text-slate-400 mt-1">{{ $r->remarks }}</div>@endif</td>
                        <td class="px-5 py-3 text-right">@if($r->status==='pending')<form method="POST" action="{{ route('employee.leave.cancel', $r) }}" onsubmit="return confirm('Cancel this request?')">@csrf @method('DELETE')<button class="text-xs text-red-600">Cancel</button></form>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-8 text-center text-slate-400">No leave requests yet.</td></tr>
                @endforelse
                </tbody>
            </table>
            <div class="p-4">{{ $requests->links() }}</div>
        </div>
    </div>
</div>
@endsection
