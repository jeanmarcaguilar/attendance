@extends('layouts.app')
@section('title', 'Work Schedules')
@section('breadcrumb')<span class="text-sm font-semibold text-slate-900">Work Schedules</span>@endsection
@section('content')
<div class="bg-white rounded-xl border border-slate-200">
    <div class="p-5 border-b border-slate-100 flex justify-between items-center">
        <h3 class="font-semibold">Work Schedules</h3>
        <a href="{{ route('admin.schedules.create') }}" class="bg-indigo-600 text-white text-sm px-4 py-2 rounded-lg">+ New Schedule</a>
    </div>
    <table class="w-full text-sm">
        <thead><tr class="text-left text-xs text-slate-500 border-b border-slate-100"><th class="px-5 py-3">Name</th><th class="px-5 py-3">Hours</th><th class="px-5 py-3">Break</th><th class="px-5 py-3">Grace</th><th class="px-5 py-3">Absence Cutoff</th><th class="px-5 py-3">Days</th><th class="px-5 py-3">Employees</th><th class="px-5 py-3"></th></tr></thead>
        <tbody>
        @php $dayNames=[1=>'Mon',2=>'Tue',3=>'Wed',4=>'Thu',5=>'Fri',6=>'Sat',7=>'Sun']; @endphp
        @forelse($schedules as $s)
            <tr class="border-b border-slate-50">
                <td class="px-5 py-3 font-medium">{{ $s->name }} <span class="text-xs text-slate-400">{{ $s->shift_type }}</span></td>
                <td class="px-5 py-3">{{ substr($s->start_time,0,5) }}–{{ substr($s->end_time,0,5) }}{{ $s->is_overnight?' +1d':'' }}</td>
                <td class="px-5 py-3 text-slate-500">{{ $s->break_minutes }}m</td>
                <td class="px-5 py-3 text-slate-500">{{ $s->grace_period_minutes }}m</td>
                <td class="px-5 py-3 text-slate-500">{{ $s->absence_cutoff ? substr($s->absence_cutoff,0,5) : '—' }}</td>
                <td class="px-5 py-3 text-xs text-slate-500">{{ collect($s->working_days ?? [1,2,3,4,5])->map(fn($d)=>$dayNames[$d]??$d)->implode(', ') }}</td>
                <td class="px-5 py-3">{{ $s->employees_count }}</td>
                <td class="px-5 py-3 text-right space-x-2">
                    <a href="{{ route('admin.schedules.edit', $s) }}" class="text-indigo-600 text-xs font-medium">Edit</a>
                    <form method="POST" action="{{ route('admin.schedules.destroy', $s) }}" class="inline" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button class="text-red-600 text-xs">Delete</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="px-5 py-8 text-center text-slate-400">No schedules.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="p-4">{{ $schedules->links() }}</div>
</div>
@endsection
