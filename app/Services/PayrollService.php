<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\OvertimeRequest;
use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use App\Models\SalaryComponent;
use App\Models\StatutoryContributionRate;
use App\Models\SystemSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PayrollService
{
    public function __construct(private AttendanceService $attendance) {}

    /**
     * Generate (or regenerate while editable) payroll records for every active employee
     * in a payroll period. Runs inside a transaction; idempotent per employee.
     */
    public function generate(PayrollPeriod $period): int
    {
        if (!$period->isEditable()) {
            throw new \DomainException('Payroll period is not editable in its current status.');
        }

        $period->update(['status' => 'processing']);
        $count = 0;

        Employee::where('employment_status', 'active')
            ->with(['workSchedule', 'salaryComponents' => fn ($q) => $q->where('is_active', true)])
            ->chunk(50, function ($employees) use ($period, &$count) {
                foreach ($employees as $employee) {
                    DB::transaction(fn () => $this->computeFor($period, $employee));
                    $count++;
                }
            });

        return $count;
    }

    /**
     * Compute and persist one employee's payroll for a period.
     */
    public function computeFor(PayrollPeriod $period, Employee $employee): PayrollRecord
    {
        $start = $period->start_date->copy();
        $end = $period->end_date->copy();

        $records = AttendanceRecord::where('employee_id', $employee->id)
            ->whereBetween('work_date', [$start->toDateString(), $end->toDateString()])
            ->get();

        // Aggregate attendance
        $presentDays = $records->whereIn('status', ['present', 'late', 'undertime', 'half_day'])->count();
        $lateDays = $records->where('status', 'late')->count();
        $absentDays = $records->where('status', 'absent')->count();
        $onLeaveDays = $records->where('status', 'on_leave')->count();
        $holidayDays = $records->where('status', 'holiday')->count();
        $restDays = $records->where('status', 'rest_day')->count();
        $missingOutDays = $records->where('status', 'missing_time_out')->count();

        $totalWorkingHours = (float) $records->sum('working_hours');
        $totalLateMinutes = (int) $records->sum('late_minutes');
        $totalUndertimeMinutes = (int) $records->sum('undertime_minutes');
        $totalNightDiffMinutes = (int) $records->sum('night_diff_minutes');

        // Approved & verified overtime in period
        $otRequests = OvertimeRequest::where('employee_id', $employee->id)
            ->where('status', 'verified')
            ->whereBetween('work_date', [$start->toDateString(), $end->toDateString()])
            ->get();
        $otHours = (float) $otRequests->sum('hours');

        // Rates
        $divisor = (float) SystemSetting::get('payroll.day_divisor', 26);
        $monthlyRate = (float) $employee->salary_rate;
        $dailyRate = $employee->salary_type === 'daily'
            ? (float) ($employee->daily_rate ?? $monthlyRate)
            : ($divisor > 0 ? $monthlyRate / $divisor : 0);
        $hourlyRate = $divisor > 0 ? $dailyRate / 8 : 0;

        // Earnings
        $basicSalary = 0.0;
        $regularEarnings = 0.0;
        $holidayEarnings = 0.0;

        if ($employee->salary_type === 'monthly') {
            $basicSalary = $monthlyRate;
            // Holiday pay: paid holidays worked or not worked (paid holiday = 1 day rate)
            $holidayEarnings = $holidayDays * $dailyRate;
        } elseif ($employee->salary_type === 'daily') {
            $workedDays = $presentDays + $onLeaveDays; // paid leave counts as worked
            $basicSalary = $workedDays * $dailyRate;
            $holidayEarnings = $holidayDays * $dailyRate * 2; // holiday premium approx 200%
        } else { // hourly
            $basicSalary = $totalWorkingHours * $hourlyRate;
            $regularEarnings = 0.0;
        }

        // Overtime: 125% of hourly rate
        $otMultiplier = (float) SystemSetting::get('payroll.overtime_multiplier', 1.25);
        $overtimeEarnings = round($otHours * $hourlyRate * $otMultiplier, 2);

        // Night differential 10% of hourly for hours between 10pm-6am
        $nightDiffHours = $totalNightDiffMinutes / 60;
        $nightDiffEarnings = round($nightDiffHours * $hourlyRate * 0.10, 2);
        $regularEarnings += $nightDiffEarnings;

        // Allowances & bonuses & other components
        $allowances = 0.0;
        $bonuses = 0.0;
        $otherDeductions = 0.0;
        foreach ($employee->salaryComponents as $comp) {
            if ($comp->frequency === 'monthly') {
                if ($comp->type === 'allowance') {
                    $allowances += (float) $comp->amount;
                } elseif ($comp->type === 'bonus') {
                    $bonuses += (float) $comp->amount;
                } elseif (in_array($comp->type, ['deduction', 'loan', 'advance'])) {
                    $otherDeductions += (float) $comp->amount;
                }
            }
        }

        $gross = $basicSalary + $regularEarnings + $overtimeEarnings + $holidayEarnings + $allowances + $bonuses;

        // Absence deductions: monthly/daily employees lose day rate per absence
        $absenceDeductions = 0.0;
        if ($employee->salary_type !== 'hourly') {
            $absenceDeductions = round($absentDays * $dailyRate, 2);
        } else {
            // hourly: unpaid absences are simply not paid (already reflected)
            $absenceDeductions = 0.0;
        }

        // Late & undertime deductions (configurable, default off)
        $lateDeductionEnabled = (bool) SystemSetting::get('payroll.deduct_late', false);
        $undertimeEnabled = (bool) SystemSetting::get('payroll.deduct_undertime', false);
        $lateDeductions = $lateDeductionEnabled ? round(($totalLateMinutes / 60) * $hourlyRate, 2) : 0.0;
        $undertimeDeductions = $undertimeEnabled ? round(($totalUndertimeMinutes / 60) * $hourlyRate, 2) : 0.0;

        // Statutory deductions based on gross (monthly-equivalent basis)
        $periodDays = max(1, $start->diffInDays($end) + 1);
        $monthlyEquivalent = $periodDays >= 28 ? $gross : round($gross * (26 / max(1, $periodDays)), 2);

        [$sss, $philhealth, $pagibig] = $this->statutoryContributions($monthlyEquivalent, $end);

        $taxable = $gross - $sss - $philhealth - $pagibig;
        $withholdingTax = $this->withholdingTax($taxable * (26 / max(1, $periodDays)), $end);

        $totalDeductions = $absenceDeductions + $lateDeductions + $undertimeDeductions
            + $otherDeductions + $sss + $philhealth + $pagibig + $withholdingTax;

        $net = round($gross - $totalDeductions, 2);
        if ($net < 0) {
            $net = 0;
        }

        $details = [
            'present_days' => $presentDays,
            'absent_days' => $absentDays,
            'on_leave_days' => $onLeaveDays,
            'holiday_days' => $holidayDays,
            'rest_days' => $restDays,
            'missing_time_out_days' => $missingOutDays,
            'late_days' => $lateDays,
            'working_hours' => $totalWorkingHours,
            'late_minutes' => $totalLateMinutes,
            'undertime_minutes' => $totalUndertimeMinutes,
            'night_diff_minutes' => $totalNightDiffMinutes,
            'overtime_hours' => $otHours,
            'day_divisor' => $divisor,
            'daily_rate' => round($dailyRate, 2),
            'hourly_rate' => round($hourlyRate, 2),
        ];

        $record = PayrollRecord::updateOrCreate(
            ['payroll_period_id' => $period->id, 'employee_id' => $employee->id],
            [
                'basic_salary' => round($basicSalary, 2),
                'regular_earnings' => round($regularEarnings, 2),
                'overtime_earnings' => $overtimeEarnings,
                'holiday_earnings' => round($holidayEarnings, 2),
                'allowances' => round($allowances, 2),
                'bonuses' => round($bonuses, 2),
                'gross_earnings' => round($gross, 2),
                'absence_deductions' => $absenceDeductions,
                'late_deductions' => $lateDeductions,
                'undertime_deductions' => $undertimeDeductions,
                'other_deductions' => round($otherDeductions, 2),
                'sss_contribution' => $sss,
                'philhealth_contribution' => $philhealth,
                'pagibig_contribution' => $pagibig,
                'withholding_tax' => $withholdingTax,
                'total_deductions' => round($totalDeductions, 2),
                'net_salary' => $net,
                'details' => $details,
            ]
        );

        // Sync line items
        $record->items()->delete();
        $items = [
            ['Basic Salary', 'earning', $basicSalary],
            ['Regular Earnings / Night Diff', 'earning', $regularEarnings],
            ['Overtime Pay', 'earning', $overtimeEarnings],
            ['Holiday Pay', 'earning', $holidayEarnings],
            ['Allowances', 'earning', $allowances],
            ['Bonuses', 'earning', $bonuses],
            ['Absence Deduction', 'deduction', -$absenceDeductions],
            ['Late Deduction', 'deduction', -$lateDeductions],
            ['Undertime Deduction', 'deduction', -$undertimeDeductions],
            ['Other Deductions', 'deduction', -$otherDeductions],
            ['SSS Contribution', 'deduction', -$sss],
            ['PhilHealth Contribution', 'deduction', -$philhealth],
            ['Pag-IBIG Contribution', 'deduction', -$pagibig],
            ['Withholding Tax', 'deduction', -$withholdingTax],
        ];
        foreach ($items as [$label, $cat, $amount]) {
            if (abs($amount) > 0.004) {
                $record->items()->create([
                    'label' => $label,
                    'category' => $cat,
                    'amount' => round($amount, 2),
                ]);
            }
        }

        return $record;
    }

    /**
     * Compute SSS / PhilHealth / Pag-IBIG from effective-dated config.
     */
    private function statutoryContributions(float $monthlySalary, Carbon $date): array
    {
        // SSS: employee share = rate% of salary within [min,max]
        $sssCfg = StatutoryContributionRate::activeFor('sss', $date)?->config ?? [];
        $sss = 0.0;
        if ($sssCfg) {
            $msc = min(max($monthlySalary, $sssCfg['msc_min'] ?? 5000), $sssCfg['msc_max'] ?? 35000);
            $sss = round($msc * ($sssCfg['employee_rate'] ?? 0.05), 2);
        }

        // PhilHealth: premium = rate% of salary within floor/ceiling, employee pays half
        $phCfg = StatutoryContributionRate::activeFor('philhealth', $date)?->config ?? [];
        $philhealth = 0.0;
        if ($phCfg) {
            $base = min(max($monthlySalary, $phCfg['floor'] ?? 10000), $phCfg['ceiling'] ?? 100000);
            $philhealth = round($base * ($phCfg['rate'] ?? 0.05) * ($phCfg['employee_share'] ?? 0.5), 2);
        }

        // Pag-IBIG: employee 2% up to max fund salary
        $hdmfCfg = StatutoryContributionRate::activeFor('pagibig', $date)?->config ?? [];
        $pagibig = 0.0;
        if ($hdmfCfg) {
            $base = min($monthlySalary, $hdmfCfg['max_fund_salary'] ?? 10000);
            $pagibig = round($base * ($hdmfCfg['employee_rate'] ?? 0.02), 2);
        }

        return [$sss, $philhealth, $pagibig];
    }

    /**
     * Progressive withholding tax from effective-dated brackets (monthly).
     */
    private function withholdingTax(float $monthlyTaxable, Carbon $date): float
    {
        $cfg = StatutoryContributionRate::activeFor('withholding_tax', $date)?->config ?? [];
        $brackets = $cfg['brackets'] ?? [];
        if (empty($brackets)) {
            return 0.0;
        }

        foreach ($brackets as $b) {
            $over = $b['over'] ?? 0;
            $rate = $b['rate'] ?? 0;
            $base = $b['base_tax'] ?? 0;
            $limit = $b['up_to'] ?? PHP_FLOAT_MAX;
            if ($monthlyTaxable <= $limit) {
                return round(max(0, $base + max(0, $monthlyTaxable - $over) * $rate), 2);
            }
        }
        $last = end($brackets);
        return round(($last['base_tax'] ?? 0) + max(0, $monthlyTaxable - ($last['over'] ?? 0)) * ($last['rate'] ?? 0), 2);
    }
}
