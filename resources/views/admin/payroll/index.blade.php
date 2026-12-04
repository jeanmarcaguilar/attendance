@extends('layouts.app')
@section('title', 'Payroll')
@section('breadcrumb')<span class="text-sm font-semibold text-slate-900">Payroll Management</span>@endsection
@section('content')
<div class="bg-white rounded-xl border border-slate-200">
    <div class="p-5 border-b border-slate-100 flex justify-between items-center">
        <h3 class="font-semibold">Payroll Periods</h3>
        <a href="{{ route('admin.payroll.create') }}" class="bg-indigo-600 text-white text-sm px-4 py-2 rounded-lg">+ New Period</a>
    </div>
    <table class="w-full text-sm">
        <thead><tr class="text-left text-xs text-slate-500 border-b border-slate-100"><th class="px-5 py-3">Period</th><th class="px-5 py-3">Dates</th><th class="px-5 py-3">Employees</th><th class="px-5 py-3">Net Total</th><th class="px-5 py-3">Status</th><th class="px-5 py-3"></th></tr></thead>
        <tbody>
        @php $badge = ['draft'=>'bg-slate-100 text-slate-600','processing'=>'bg-blue-50 text-blue-700','pending_approval'=>'bg-amber-50 text-amber-700','approved'=>'bg-emerald-50 text-emerald-700','rejected'=>'bg-red-50 text-red-700','released'=>'bg-indigo-50 text-indigo-700','locked'=>'bg-slate-800 text-white']; @endphp
        @forelse($periods as $p)
            <tr class="border-b border-slate-50">
                <td class="px-5 py-3 font-medium">{{ $p->name }}</td>
                <td class="px-5 py-3 text-slate-500">{{ $p->start_date->format('M d') }} – {{ $p->end_date->format('M d, Y') }}</td>
                <td class="px-5 py-3">{{ $p->records_count }}</td>
                <td class="px-5 py-3 font-medium">₱{{ number_format($p->totalNet()) }}</td>
                <td class="px-5 py-3"><span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $badge[$p->status] ?? 'bg-slate-100' }}">{{ ucfirst(str_replace('_',' ',$p->status)) }}</span></td>
                <td class="px-5 py-3 text-right"><a href="{{ route('admin.payroll.show', $p) }}" class="text-indigo-600 text-xs font-medium">Open</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="px-5 py-8 text-center text-slate-400">No payroll periods yet.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="p-4">{{ $periods->links() }}</div>
</div>
@endsection
