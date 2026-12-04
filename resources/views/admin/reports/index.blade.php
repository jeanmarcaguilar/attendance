@extends('layouts.app')
@section('title', 'Reports')
@section('breadcrumb')<span class="text-sm font-semibold text-slate-900">Reports</span>@endsection
@section('content')
<div class="grid md:grid-cols-2 lg:grid-cols-3 gap-4">
    @php
    $reports = [
        ['Attendance Report','Daily/period attendance with filters & Excel export','admin.reports.attendance','scan-line','indigo'],
        ['Leave Report','All leave requests and statuses','admin.reports.leave','calendar-days','blue'],
        ['Overtime Report','OT requests, approvals, verification','admin.reports.overtime','clock','cyan'],
        ['Payroll Summary','All payroll periods','admin.reports.payroll','wallet','emerald'],
    ];
    @endphp
    @foreach($reports as [$title,$desc,$route,$icon,$color])
    <a href="{{ route($route) }}" class="bg-white rounded-xl border border-slate-200 p-5 hover:border-indigo-300 hover:shadow-sm transition">
        <div class="w-10 h-10 rounded-lg bg-{{ $color }}-50 text-{{ $color }}-600 flex items-center justify-center mb-3"><i data-lucide="{{ $icon }}" class="w-5 h-5"></i></div>
        <div class="font-semibold text-slate-900">{{ $title }}</div>
        <div class="text-xs text-slate-500 mt-1">{{ $desc }}</div>
    </a>
    @endforeach
</div>
@endsection
