@extends('layouts.app')
@section('title', 'My Dashboard')
@section('breadcrumb')<span class="text-sm font-semibold text-slate-900">Welcome, {{ $employee->first_name }}</span>@endsection
@section('content')
<div class="grid lg:grid-cols-3 gap-6">
    {{-- Profile + QR card --}}
    <div class="space-y-6">
        <div class="bg-white rounded-xl border border-slate-200 p-6 text-center">
            <div class="flex justify-center mb-3">
                <x-avatar size="80" />
            </div>
            <h2 class="font-bold text-lg text-slate-900">{{ $employee->full_name }}</h2>
            <div class="text-sm text-slate-500">{{ $employee->employee_no }}</div>
            <div class="text-sm text-slate-500">{{ $employee->department?->name }} · {{ $employee->position?->title }}</div>
            <div class="mt-3">
                @if($employee->activeQrCode)
                    <img src="{{ route('qr.image', $employee) }}" alt="QR" class="w-40 h-40 mx-auto rounded-lg border border-slate-200">
                    <a href="{{ route('qr.show', $employee) }}" class="text-xs text-indigo-600 hover:underline">View / download QR</a>
                @else
                    <p class="text-sm text-amber-600">No active QR code — contact HR.</p>
                @endif
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h3 class="font-semibold text-slate-900 mb-3">Today's Attendance</h3>
            @if($todayRecord)
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between"><span class="text-slate-500">Status</span><span class="font-semibold capitalize {{ $todayRecord->status==='absent'?'text-red-600':($todayRecord->status==='late'?'text-amber-600':'text-emerald-600') }}">{{ str_replace('_',' ',$todayRecord->status) }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Time In</span><span class="font-medium">{{ $todayRecord->time_in ? substr($todayRecord->time_in,0,5) : '—' }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Time Out</span><span class="font-medium">{{ $todayRecord->time_out ? substr($todayRecord->time_out,0,5) : '—' }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Working Hours</span><span class="font-medium">{{ $todayRecord->working_hours }}h</span></div>
                    @if($todayRecord->late_minutes > 0)<div class="flex justify-between"><span class="text-slate-500">Late</span><span class="text-amber-600 font-medium">{{ $todayRecord->late_minutes }} min</span></div>@endif
                </div>
            @else
                <p class="text-sm text-slate-400">No attendance record for today yet. Scan your QR at the office kiosk.</p>
            @endif
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h3 class="font-semibold text-slate-900 mb-3">Leave Balance ({{ $today->year }})</h3>
            <div class="space-y-2">
                @forelse($balances as $b)
                    <div class="flex justify-between text-sm">
                        <span class="text-slate-600">{{ $b->leaveType->name }}</span>
                        <span class="font-semibold">{{ (float)$b->remainingAttribute() }} / {{ (float)$b->credits }}</span>
                    </div>
                @empty
                    <p class="text-sm text-slate-400">No balances configured.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Main column --}}
    <div class="lg:col-span-2 space-y-6">
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
            @foreach([['Present',$summary['present'],'emerald'],['Absent',$summary['absent'],'red'],['Late',$summary['late'],'amber'],['On Leave',$summary['leave'],'blue'],['Hours',$summary['hours'],'indigo']] as [$l,$v,$c])
            <div class="bg-white rounded-xl border border-slate-200 p-4 text-center">
                <div class="text-xl font-bold text-{{ $c }}-600">{{ $v }}</div>
                <div class="text-[11px] text-slate-500 mt-1">{{ $l }} · {{ $today->format('M') }}</div>
            </div>
            @endforeach
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h3 class="font-semibold text-slate-900 mb-4">Attendance Calendar — {{ $today->format('F Y') }}</h3>
            <div class="grid grid-cols-7 gap-1 text-xs">
                @foreach(['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $d)<div class="text-center font-medium text-slate-400 py-1">{{ $d }}</div>@endforeach
                @php $first = $today->copy()->startOfMonth(); $offset = $first->dayOfWeekIso - 1; @endphp
                @for($i=0;$i<$offset;$i++)<div></div>@endfor
                @for($day=1;$day<=$today->daysInMonth;$day++)
                    @php $ds = $today->copy()->startOfMonth()->addDays($day-1)->toDateString(); $st = $calendar[$ds] ?? null; @endphp
                    <div class="aspect-square rounded-lg flex items-center justify-center font-medium
                        {{ $ds===$today->toDateString() ? 'ring-2 ring-indigo-500' : '' }}
                        {{ $st==='present' ? 'bg-emerald-100 text-emerald-700' : ($st==='late'||$st==='undertime' ? 'bg-amber-100 text-amber-700' : ($st==='absent' ? 'bg-red-100 text-red-700' : ($st==='on_leave' ? 'bg-blue-100 text-blue-700' : ($st==='holiday' ? 'bg-violet-100 text-violet-700' : ($st==='rest_day' ? 'bg-slate-100 text-slate-400' : 'bg-white border border-slate-100 text-slate-500'))))) }}">
                        {{ $day }}
                    </div>
                @endfor
            </div>
            <div class="flex flex-wrap gap-3 mt-3 text-[11px] text-slate-500">
                <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded bg-emerald-200"></span> Present</span>
                <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded bg-amber-200"></span> Late</span>
                <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded bg-red-200"></span> Absent</span>
                <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded bg-blue-200"></span> Leave</span>
                <span class="flex items-center gap-1"><span class="w-2.5 h-2.5 rounded bg-violet-200"></span> Holiday</span>
            </div>
        </div>

        <div class="grid md:grid-cols-2 gap-6">
            <div class="bg-white rounded-xl border border-slate-200 p-5">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-semibold text-slate-900">Recent Leave Requests</h3>
                    <a href="{{ route('employee.leave.index') }}" class="text-xs text-indigo-600 hover:underline">View all</a>
                </div>
                <div class="space-y-2">
                    @forelse($leaveRequests as $lr)
                        <div class="border border-slate-200 rounded-lg p-3 text-sm">
                            <div class="flex justify-between"><span class="font-medium">{{ $lr->leaveType->name }}</span>
                            <span class="text-xs px-2 py-0.5 rounded-full {{ $lr->status==='approved'?'bg-emerald-50 text-emerald-700':($lr->status==='rejected'?'bg-red-50 text-red-700':'bg-amber-50 text-amber-700') }}">{{ $lr->status }}</span></div>
                            <div class="text-xs text-slate-500 mt-1">{{ $lr->start_date->format('M d') }} – {{ $lr->end_date->format('M d, Y') }} · {{ $lr->days }} day(s)</div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400">No leave requests.</p>
                    @endforelse
                </div>
            </div>
            <div class="bg-white rounded-xl border border-slate-200 p-5">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-semibold text-slate-900">Latest Payslip</h3>
                    <a href="{{ route('employee.payslips') }}" class="text-xs text-indigo-600 hover:underline">View all</a>
                </div>
                @if($latestPayslip)
                    <div class="border border-slate-200 rounded-lg p-4 text-sm">
                        <div class="font-medium">{{ $latestPayslip->period->name }}</div>
                        <div class="text-slate-500 text-xs">{{ $latestPayslip->period->start_date->format('M d') }} – {{ $latestPayslip->period->end_date->format('M d, Y') }}</div>
                        <div class="flex justify-between mt-3"><span class="text-slate-500">Net Salary</span><span class="font-bold text-emerald-700">₱{{ number_format($latestPayslip->net_salary, 2) }}</span></div>
                        <a href="{{ route('payslips.pdf', $latestPayslip) }}" class="mt-3 inline-flex items-center gap-1 text-xs text-indigo-600 hover:underline"><i data-lucide="download" class="w-3.5 h-3.5"></i> Download PDF</a>
                    </div>
                @else
                    <p class="text-sm text-slate-400">No payslips available yet.</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
