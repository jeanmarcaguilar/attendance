<!DOCTYPE html>
<html>
<head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans,sans-serif;font-size:11px;color:#1e293b}
h1{font-size:16px}h3{font-size:12px;text-transform:uppercase;color:#64748b;border-bottom:1px solid #e2e8f0;padding-bottom:4px;margin-top:14px}
table{width:100%;border-collapse:collapse}td{padding:3px 4px;border-bottom:1px solid #f1f5f9}
.r{text-align:right}.b{font-weight:bold}.g{background:#f8fafc;padding:6px}
</style></head>
<body>
<h1>{{ config('app.name') }} — Payslip</h1>
<p>Period: <b>{{ $record->period->name }}</b> ({{ $record->period->start_date->format('M d') }} – {{ $record->period->end_date->format('M d, Y') }})<br>
Generated: {{ now()->format('M d, Y h:i A') }} · Payment status: <b>{{ ucfirst($record->payment_status) }}</b></p>
<h3>Employee</h3>
<table><tr><td>Name</td><td class="b">{{ $record->employee->full_name }}</td><td>Employee No.</td><td class="b">{{ $record->employee->employee_no }}</td></tr>
<tr><td>Department</td><td>{{ $record->employee->department?->name }}</td><td>Position</td><td>{{ $record->employee->position?->title }}</td></tr>
<tr><td>Salary Type</td><td class="b">{{ ucfirst($record->employee->salary_type) }}</td><td>Rate</td><td>₱{{ number_format($record->employee->salary_rate,2) }}</td></tr></table>
<h3>Earnings</h3>
<table>
<tr><td>Basic Salary</td><td class="r">{{ number_format($record->basic_salary,2) }}</td><td>Overtime</td><td class="r">{{ number_format($record->overtime_earnings,2) }}</td></tr>
<tr><td>Regular / Night Diff</td><td class="r">{{ number_format($record->regular_earnings,2) }}</td><td>Holiday Pay</td><td class="r">{{ number_format($record->holiday_earnings,2) }}</td></tr>
<tr><td>Allowances</td><td class="r">{{ number_format($record->allowances,2) }}</td><td>Bonuses</td><td class="r">{{ number_format($record->bonuses,2) }}</td></tr>
<tr class="g"><td class="b">Gross Earnings</td><td class="r b">{{ number_format($record->gross_earnings,2) }}</td><td></td><td></td></tr>
</table>
<h3>Deductions</h3>
<table>
<tr><td>Absence</td><td class="r">{{ number_format($record->absence_deductions,2) }}</td><td>Undertime</td><td class="r">{{ number_format($record->undertime_deductions,2) }}</td></tr>
<tr><td>Late</td><td class="r">{{ number_format($record->late_deductions,2) }}</td><td>Other Deductions</td><td class="r">{{ number_format($record->other_deductions,2) }}</td></tr>
<tr><td>SSS</td><td class="r">{{ number_format($record->sss_contribution,2) }}</td><td>PhilHealth</td><td class="r">{{ number_format($record->philhealth_contribution,2) }}</td></tr>
<tr><td>Pag-IBIG</td><td class="r">{{ number_format($record->pagibig_contribution,2) }}</td><td>Withholding Tax</td><td class="r">{{ number_format($record->withholding_tax,2) }}</td></tr>
<tr class="g"><td class="b">Total Deductions</td><td class="r b">{{ number_format($record->total_deductions,2) }}</td><td></td><td></td></tr>
</table>
<p style="font-size:14px"><b>NET PAY: ₱{{ number_format($record->net_salary,2) }}</b></p>
@if($record->details)
<p style="font-size:9px;color:#64748b">Days: present {{ $record->details['present_days'] ?? 0 }} · absent {{ $record->details['absent_days'] ?? 0 }} · leave {{ $record->details['on_leave_days'] ?? 0 }} · holiday {{ $record->details['holiday_days'] ?? 0 }} · working hrs {{ $record->details['working_hours'] ?? 0 }} · OT hrs {{ $record->details['overtime_hours'] ?? 0 }}</p>
@endif
<p style="font-size:9px;color:#94a3b8;margin-top:20px">This is a computer-generated payslip. {{ config('app.name') }}.</p>
</body></html>
