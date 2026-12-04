<?php

namespace App\Http\Controllers;

use App\Models\WorkSchedule;
use App\Services\AuditService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ScheduleController extends Controller
{
    public function index()
    {
        $schedules = WorkSchedule::withCount('employees')->orderBy('name')->paginate(15);
        return view('admin.schedules.index', compact('schedules'));
    }

    public function create()
    {
        return view('admin.schedules.form', ['schedule' => new WorkSchedule]);
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $data = $this->validateSchedule($request);
        WorkSchedule::create($data);
        AuditService::log('schedule.created', null, $data);
        return redirect()->route('admin.schedules.index')->with('success', 'Schedule created.');
    }

    public function edit(WorkSchedule $schedule)
    {
        return view('admin.schedules.form', compact('schedule'));
    }

    public function update(Request $request, WorkSchedule $schedule)
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $data = $this->validateSchedule($request, $schedule->id);
        $schedule->update($data);
        AuditService::log('schedule.updated', $schedule);
        return redirect()->route('admin.schedules.index')->with('success', 'Schedule updated.');
    }

    public function destroy(WorkSchedule $schedule)
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        if ($schedule->employees()->exists()) {
            return back()->withErrors(['name' => 'Cannot delete a schedule assigned to employees. Deactivate it instead.']);
        }
        $schedule->delete();
        return redirect()->route('admin.schedules.index')->with('success', 'Schedule deleted.');
    }

    private function validateSchedule(Request $request, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('work_schedules', 'name')->ignore($ignoreId)],
            'code' => ['nullable', 'string', 'max:20', Rule::unique('work_schedules', 'code')->ignore($ignoreId)],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'break_start' => ['nullable', 'date_format:H:i'],
            'break_end' => ['nullable', 'date_format:H:i'],
            'break_minutes' => ['nullable', 'integer', 'min:0', 'max:480'],
            'grace_period_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
            'absence_cutoff' => ['nullable', 'date_format:H:i'],
            'working_days' => ['nullable', 'array'],
            'working_days.*' => ['integer', 'between:1,7'],
            'is_overnight' => ['boolean'],
            'shift_type' => ['required', Rule::in(['regular', 'night'])],
            'is_active' => ['boolean'],
        ]);

        $data['working_days'] = $data['working_days'] ?? null;
        return $data;
    }
}
