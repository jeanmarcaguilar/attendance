@extends('layouts.app')
@section('title', 'Executive Dashboard')
@section('breadcrumb')<span class="text-sm font-semibold text-slate-900">Executive Dashboard</span>@endsection
@section('content')
@php
    $stat = fn($label,$value,$icon,$color='indigo') => '
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <div class="flex items-center justify-between">
            <div><div class="text-2xl font-bold text-slate-900">'.$value.'</div><div class="text-xs text-slate-500 mt-1">'.$label.'</div></div>
            <div class="w-10 h-10 rounded-lg bg-'.$color.'-50 text-'.$color.'-600 flex items-center justify-center"><i data-lucide="'.$icon.'" class="w-5 h-5"></i></div>
        </div>
    </div>';
@endphp

<div class="flex justify-end mb-4">
    <a href="{{ route('my.qr') }}" class="inline-flex items-center gap-2 bg-white border border-slate-200 rounded-lg px-4 py-2 text-sm font-medium text-slate-700 hover:border-indigo-300 hover:bg-indigo-50"><i data-lucide="qr-code" class="w-4 h-4 text-indigo-600"></i> My QR Code</a>
</div>

<div class="grid grid-cols-2 md:grid-cols-4 xl:grid-cols-8 gap-4 mb-6">
    {!! $stat('Total Employees', $totalEmployees, 'users', 'indigo') !!}
    {!! $stat('Present Today', $presentToday, 'user-check', 'emerald') !!}
    {!! $stat('Absent Today', $absentToday, 'user-x', 'red') !!}
    {!! $stat('Late Today', $lateToday, 'clock', 'amber') !!}
    {!! $stat('On Leave', $onLeaveToday, 'calendar-days', 'blue') !!}
    {!! $stat('Attendance %', $attendancePct.'%', 'percent', 'cyan') !!}
    {!! $stat('Monthly Payroll', '₱'.number_format($monthlyPayroll), 'wallet', 'violet') !!}
    {!! $stat('Pending Payroll', $pendingPayroll->count(), 'file-warning', 'orange') !!}
</div>

<div class="grid lg:grid-cols-3 gap-6 mb-6">
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5">
        <h3 class="font-semibold text-slate-900 mb-4">Attendance Trend (6 months)</h3>
        <canvas id="trendChart" height="110"></canvas>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <h3 class="font-semibold text-slate-900 mb-4">Payroll Expenses (6 months)</h3>
        <canvas id="payrollChart" height="110"></canvas>
    </div>
</div>

<div class="grid lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <h3 class="font-semibold text-slate-900 mb-4">Department Attendance Today</h3>
        <div class="space-y-3">
            @forelse($deptStats as $d)
                <div>
                    <div class="flex justify-between text-sm mb-1"><span class="font-medium">{{ $d['name'] }}</span><span class="text-slate-500">{{ $d['present'] }}/{{ $d['total'] }} · {{ $d['pct'] }}%</span></div>
                    <div class="h-2 bg-slate-100 rounded-full"><div class="h-2 bg-indigo-500 rounded-full" style="width:{{ $d['pct'] }}%"></div></div>
                </div>
            @empty
                <p class="text-sm text-slate-400">No departments yet.</p>
            @endforelse
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-semibold text-slate-900">Pending Payroll Approvals</h3>
            <a href="{{ route('admin.payroll.index') }}" class="text-xs text-indigo-600 hover:underline">View all</a>
        </div>
        <div class="space-y-3">
            @forelse($pendingPayroll as $p)
                <a href="{{ route('admin.payroll.show', $p) }}" class="block border border-slate-200 rounded-lg p-3 hover:border-indigo-300">
                    <div class="text-sm font-semibold">{{ $p->name }}</div>
                    <div class="text-xs text-slate-500">{{ $p->start_date->format('M d') }} – {{ $p->end_date->format('M d, Y') }} · {{ $p->records_count ?? $p->records()->count() }} employees · ₱{{ number_format($p->totalNet()) }}</div>
                </a>
            @empty
                <p class="text-sm text-slate-400">No payroll awaiting approval.</p>
            @endforelse
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5">
        <h3 class="font-semibold text-slate-900 mb-4">Recent Activity</h3>
        <div class="space-y-3">
            @forelse($recentActivity as $log)
                <div class="flex gap-3 text-sm">
                    <div class="w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center shrink-0"><i data-lucide="activity" class="w-4 h-4 text-slate-500"></i></div>
                    <div class="min-w-0">
                        <div class="font-medium truncate">{{ $log->action }} <span class="text-slate-400 font-normal">by {{ $log->user?->name ?? 'system' }}</span></div>
                        <div class="text-xs text-slate-400">{{ $log->created_at->diffForHumans() }}</div>
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-400">No activity yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
const trend = @json($trend);
const payroll = @json($payrollTrend);
new Chart(document.getElementById('trendChart'), {
    type: 'bar',
    data: { labels: trend.map(t=>t.label), datasets: [
        { label:'Present', data: trend.map(t=>t.present), backgroundColor:'#4f46e5' },
        { label:'Absent', data: trend.map(t=>t.absent), backgroundColor:'#f87171' },
    ]},
    options: { responsive:true, plugins:{legend:{position:'bottom'}}, scales:{y:{beginAtZero:true}} }
});
new Chart(document.getElementById('payrollChart'), {
    type: 'line',
    data: { labels: payroll.map(t=>t.label), datasets: [{ label:'Net Payroll (₱)', data: payroll.map(t=>t.amount), borderColor:'#059669', backgroundColor:'#a7f3d0', fill:true, tension:.35 }]},
    options: { responsive:true, plugins:{legend:{display:false}}, scales:{y:{beginAtZero:true}} }
});
</script>
@endsection
