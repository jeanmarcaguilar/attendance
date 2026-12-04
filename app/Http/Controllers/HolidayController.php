<?php

namespace App\Http\Controllers;

use App\Models\Holiday;
use App\Services\AuditService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HolidayController extends Controller
{
    public function index(Request $request)
    {
        $query = Holiday::query()->orderBy('date');
        if ($request->filled('year')) {
            $query->whereYear('date', $request->year);
        }
        $holidays = $query->paginate(20)->withQueryString();
        $years = Holiday::selectRaw('YEAR(date) as y')->distinct()->orderByDesc('y')->pluck('y');
        return view('admin.holidays.index', compact('holidays', 'years'));
    }

    public function create()
    {
        return view('admin.holidays.form', ['holiday' => new Holiday]);
    }

    public function store(Request $request)
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $data = $this->validateHoliday($request);
        Holiday::create($data + ['created_by' => $request->user()->id]);
        AuditService::log('holiday.created', null, $data);
        return redirect()->route('admin.holidays.index')->with('success', 'Holiday added.');
    }

    public function edit(Holiday $holiday)
    {
        return view('admin.holidays.form', compact('holiday'));
    }

    public function update(Request $request, Holiday $holiday)
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $data = $this->validateHoliday($request, $holiday->id);
        $holiday->update($data);
        AuditService::log('holiday.updated', $holiday);
        return redirect()->route('admin.holidays.index')->with('success', 'Holiday updated.');
    }

    public function destroy(Holiday $holiday)
    {
        abort_unless(auth()->user()->isAdmin(), 403);
        $holiday->delete();
        AuditService::log('holiday.deleted', $holiday);
        return redirect()->route('admin.holidays.index')->with('success', 'Holiday removed.');
    }

    private function validateHoliday(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'date' => ['required', 'date', Rule::unique('holidays', 'date')->where('name', $request->name)->ignore($ignoreId)],
            'type' => ['required', Rule::in(['regular', 'special', 'company', 'custom'])],
            'is_recurring' => ['boolean'],
            'is_paid' => ['boolean'],
            'is_active' => ['boolean'],
        ]);
    }
}
