<?php

namespace App\Http\Controllers;

use App\Models\OvertimeRequest;
use App\Services\AuditService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OvertimeController extends Controller
{
    public function index(Request $request)
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403);
        $requests = OvertimeRequest::where('employee_id', $employee->id)->latest()->paginate(10);
        return view('employee.overtime.index', compact('requests', 'employee'));
    }

    public function store(Request $request)
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403);

        $data = $request->validate([
            'work_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        $start = Carbon::parse($data['work_date'].' '.$data['start_time']);
        $end = Carbon::parse($data['work_date'].' '.$data['end_time']);
        $hours = round($start->diffInMinutes($end) / 60, 2);

        OvertimeRequest::create($data + ['employee_id' => $employee->id, 'hours' => $hours]);
        return back()->with('success', 'Overtime request submitted.');
    }

    public function manage(Request $request)
    {
        $query = OvertimeRequest::with(['employee.department'])->latest();
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        $requests = $query->paginate(15)->withQueryString();
        return view('admin.overtime.index', compact('requests'));
    }

    public function approve(Request $request, OvertimeRequest $overtimeRequest)
    {
        abort_unless($overtimeRequest->status === 'pending', 422);
        abort_unless($request->user()->isAdmin() || $request->user()->isCeo(), 403);

        DB::transaction(function () use ($overtimeRequest, $request) {
            // Admin approves -> goes to verified pool pending HR verification;
            // CEO approval marks verified directly.
            if ($request->user()->isCeo()) {
                $overtimeRequest->update([
                    'status' => 'verified',
                    'approved_by' => $request->user()->id,
                    'verified_by' => $request->user()->id,
                    'approved_at' => now(),
                    'verified_at' => now(),
                    'remarks' => $request->input('remarks'),
                ]);
            } else {
                $overtimeRequest->update([
                    'status' => 'approved',
                    'approved_by' => $request->user()->id,
                    'approved_at' => now(),
                    'remarks' => $request->input('remarks'),
                ]);
            }
        });

        AuditService::log('overtime.'.$overtimeRequest->status, $overtimeRequest);
        return back()->with('success', 'Overtime request updated.');
    }

    public function reject(Request $request, OvertimeRequest $overtimeRequest)
    {
        abort_unless($overtimeRequest->status === 'pending', 422);
        abort_unless($request->user()->isAdmin() || $request->user()->isCeo(), 403);
        $request->validate(['remarks' => ['required', 'string', 'max:500']]);

        $overtimeRequest->update([
            'status' => 'rejected',
            'remarks' => $request->remarks,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        AuditService::log('overtime.rejected', $overtimeRequest);
        return back()->with('success', 'Overtime request rejected.');
    }

    public function verify(Request $request, OvertimeRequest $overtimeRequest)
    {
        abort_unless($overtimeRequest->status === 'approved', 422, 'Only approved requests can be verified.');
        abort_unless($request->user()->isAdmin() || $request->user()->isCeo(), 403);

        $overtimeRequest->update([
            'status' => 'verified',
            'verified_by' => $request->user()->id,
            'verified_at' => now(),
        ]);
        AuditService::log('overtime.verified', $overtimeRequest);
        return back()->with('success', 'Overtime verified for payroll.');
    }
}
