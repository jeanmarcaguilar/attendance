@extends('layouts.app')
@section('title', $schedule->exists ? 'Edit Schedule' : 'New Schedule')
@section('content')
<form method="POST" action="{{ $schedule->exists ? route('admin.schedules.update', $schedule) : route('admin.schedules.store') }}" class="max-w-3xl bg-white rounded-xl border border-slate-200 p-6 space-y-5">
    @csrf @if($schedule->exists) @method('PUT') @endif
    <div class="grid md:grid-cols-2 gap-4">
        <div><label class="block text-sm font-medium mb-1">Name *</label><input name="name" value="{{ old('name', $schedule->name) }}" required class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
        <div><label class="block text-sm font-medium mb-1">Code</label><input name="code" value="{{ old('code', $schedule->code) }}" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
        <div><label class="block text-sm font-medium mb-1">Start Time *</label><input type="time" name="start_time" value="{{ old('start_time', $schedule->start_time ? substr($schedule->start_time,0,5) : '08:00') }}" required class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
        <div><label class="block text-sm font-medium mb-1">End Time *</label><input type="time" name="end_time" value="{{ old('end_time', $schedule->end_time ? substr($schedule->end_time,0,5) : '17:00') }}" required class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
        <div><label class="block text-sm font-medium mb-1">Break Start</label><input type="time" name="break_start" value="{{ old('break_start', $schedule->break_start ? substr($schedule->break_start,0,5) : '') }}" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
        <div><label class="block text-sm font-medium mb-1">Break End</label><input type="time" name="break_end" value="{{ old('break_end', $schedule->break_end ? substr($schedule->break_end,0,5) : '') }}" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
        <div><label class="block text-sm font-medium mb-1">Break (minutes)</label><input type="number" name="break_minutes" value="{{ old('break_minutes', $schedule->break_minutes ?? 60) }}" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
        <div><label class="block text-sm font-medium mb-1">Grace Period (min)</label><input type="number" name="grace_period_minutes" value="{{ old('grace_period_minutes', $schedule->grace_period_minutes ?? 15) }}" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"></div>
        <div><label class="block text-sm font-medium mb-1">Absence Cutoff</label><input type="time" name="absence_cutoff" value="{{ old('absence_cutoff', $schedule->absence_cutoff ? substr($schedule->absence_cutoff,0,5) : '') }}" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"><p class="text-xs text-slate-400 mt-1">No time-in by this time = automatic absence.</p></div>
        <div><label class="block text-sm font-medium mb-1">Shift Type</label>
            <select name="shift_type" class="w-full rounded-lg border-slate-300 border text-sm px-3 py-2"><option value="regular" @selected(old('shift_type',$schedule->shift_type??'regular')==='regular')>Regular</option><option value="night" @selected(old('shift_type',$schedule->shift_type)==='night')>Night</option></select></div>
    </div>
    <div>
        <label class="block text-sm font-medium mb-2">Working Days</label>
        <div class="flex flex-wrap gap-3">
            @foreach([1=>'Mon',2=>'Tue',3=>'Wed',4=>'Thu',5=>'Fri',6=>'Sat',7=>'Sun'] as $n=>$name)
                <label class="flex items-center gap-1.5 text-sm"><input type="checkbox" name="working_days[]" value="{{ $n }}" @checked(in_array($n, old('working_days', $schedule->working_days ?? [1,2,3,4,5]))) class="rounded"> {{ $name }}</label>
            @endforeach
        </div>
    </div>
    <div class="flex gap-6">
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_overnight" value="1" @checked(old('is_overnight', $schedule->is_overnight)) class="rounded"> Overnight shift</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $schedule->is_active ?? true)) class="rounded"> Active</label>
    </div>
    <div class="flex gap-3"><button class="bg-indigo-600 text-white px-5 py-2 rounded-lg text-sm font-semibold">Save</button><a href="{{ route('admin.schedules.index') }}" class="border border-slate-300 px-5 py-2 rounded-lg text-sm">Cancel</a></div>
</form>
@endsection
