<?php

namespace App\Http\Controllers;

use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use App\Services\AuditService;
use App\Services\PayrollService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PayrollController extends Controller
{
    public function index(Request $request)
    {
        $periods = PayrollPeriod::withCount('records')->latest()->paginate(15);
        return view('admin.payroll.index', compact('periods'));
    }

    public function create()
    {
        return view('admin.payroll.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);

        $period = PayrollPeriod::create($data + [
            'status' => 'draft',
            'created_by' => $request->user()->id,
        ]);

        AuditService::log('payroll.period_created', $period);
        return redirect()->route('admin.payroll.show', $period)->with('success', 'Payroll period created.');
    }

    public function show(PayrollPeriod $payrollPeriod)
    {
        $payrollPeriod->load(['records.employee.department', 'records.employee.position', 'approvals.user']);
        return view('admin.payroll.show', compact('payrollPeriod'));
    }

    public function generate(Request $request, PayrollPeriod $payrollPeriod, PayrollService $service)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Only HR admins can generate payroll.');

        try {
            $count = $service->generate($payrollPeriod);
        } catch (\DomainException $e) {
            return back()->withErrors(['period' => $e->getMessage()]);
        }

        AuditService::log('payroll.generated', $payrollPeriod, ['employees' => $count]);
        return back()->with('success', "Payroll computed for {$count} employees.");
    }

    public function submit(Request $request, PayrollPeriod $payrollPeriod)
    {
        abort_unless($request->user()->isAdmin(), 403, 'Only HR admins can submit payroll.');
        abort_unless(in_array($payrollPeriod->status, ['draft', 'processing', 'rejected']), 422);
        abort_unless($payrollPeriod->records()->exists(), 422, 'Generate payroll before submitting.');

        DB::transaction(function () use ($payrollPeriod, $request) {
            $payrollPeriod->update([
                'status' => 'pending_approval',
                'submitted_by' => $request->user()->id,
                'submitted_at' => now(),
            ]);
            $payrollPeriod->approvals()->create([
                'user_id' => $request->user()->id,
                'action' => 'submitted',
                'acted_at' => now(),
            ]);
        });

        AuditService::log('payroll.submitted', $payrollPeriod);
        return back()->with('success', 'Payroll submitted for CEO approval.');
    }

    public function approve(Request $request, PayrollPeriod $payrollPeriod)
    {
        abort_unless($request->user()->isCeo(), 403, 'Only the CEO can approve payroll.');
        abort_unless($payrollPeriod->status === 'pending_approval', 422);

        $request->validate(['remarks' => ['nullable', 'string', 'max:500']]);

        DB::transaction(function () use ($payrollPeriod, $request) {
            $payrollPeriod->update(['status' => 'approved']);
            $payrollPeriod->approvals()->create([
                'user_id' => $request->user()->id,
                'action' => 'approved',
                'remarks' => $request->remarks,
                'acted_at' => now(),
            ]);
        });

        AuditService::log('payroll.approved', $payrollPeriod);
        return back()->with('success', 'Payroll approved. Payslips are now available to employees.');
    }

    public function reject(Request $request, PayrollPeriod $payrollPeriod)
    {
        abort_unless($request->user()->isCeo(), 403);
        abort_unless($payrollPeriod->status === 'pending_approval', 422);
        $request->validate(['remarks' => ['required', 'string', 'max:500']]);

        DB::transaction(function () use ($payrollPeriod, $request) {
            $payrollPeriod->update(['status' => 'rejected']);
            $payrollPeriod->approvals()->create([
                'user_id' => $request->user()->id,
                'action' => 'rejected',
                'remarks' => $request->remarks,
                'acted_at' => now(),
            ]);
        });

        AuditService::log('payroll.rejected', $payrollPeriod, [], [], $request->remarks);
        return back()->with('success', 'Payroll rejected and returned to HR.');
    }

    public function release(Request $request, PayrollPeriod $payrollPeriod)
    {
        abort_unless($request->user()->isCeo() || $request->user()->isAdmin(), 403);
        abort_unless($payrollPeriod->status === 'approved', 422, 'Only approved payroll can be released.');

        DB::transaction(function () use ($payrollPeriod) {
            $payrollPeriod->update(['status' => 'released']);
            $payrollPeriod->records()->update(['payment_status' => 'paid']);
        });
        AuditService::log('payroll.released', $payrollPeriod);
        return back()->with('success', 'Payroll marked as released/paid.');
    }

    public function lock(Request $request, PayrollPeriod $payrollPeriod)
    {
        abort_unless($request->user()->isCeo(), 403, 'Only the CEO can lock finalized payroll.');
        abort_unless(in_array($payrollPeriod->status, ['approved', 'released']), 422);

        $payrollPeriod->update(['status' => 'locked']);
        AuditService::log('payroll.locked', $payrollPeriod);
        return back()->with('success', 'Payroll locked. No further edits allowed.');
    }
}
