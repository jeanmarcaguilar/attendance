<?php

namespace Database\Seeders;

use App\Models\StatutoryContributionRate;
use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

/**
 * Philippine statutory rates — effective-dated and configurable.
 * Rates reflect 2025 schedules; update via DB when laws change.
 * Never hardcode rates in code — these rows are the source of truth.
 */
class StatutoryRatesSeeder extends Seeder
{
    public function run(): void
    {
        // SSS 2025: employee 5% of Monthly Salary Credit (5,000 - 35,000)
        StatutoryContributionRate::updateOrCreate(
            ['type' => 'sss', 'effective_from' => '2025-01-01'],
            [
                'config' => ['employee_rate' => 0.05, 'msc_min' => 5000, 'msc_max' => 35000],
                'effective_to' => null,
                'is_active' => true,
            ]
        );

        // PhilHealth 2025: 5% premium, employee pays 50%, floor 10,000 ceiling 100,000
        StatutoryContributionRate::updateOrCreate(
            ['type' => 'philhealth', 'effective_from' => '2025-01-01'],
            [
                'config' => ['rate' => 0.05, 'employee_share' => 0.5, 'floor' => 10000, 'ceiling' => 100000],
                'effective_to' => null,
                'is_active' => true,
            ]
        );

        // Pag-IBIG 2024+: employee 2%, max fund salary 10,000
        StatutoryContributionRate::updateOrCreate(
            ['type' => 'pagibig', 'effective_from' => '2024-01-01'],
            [
                'config' => ['employee_rate' => 0.02, 'max_fund_salary' => 10000],
                'effective_to' => null,
                'is_active' => true,
            ]
        );

        // BIR withholding tax — monthly TRAIN brackets
        StatutoryContributionRate::updateOrCreate(
            ['type' => 'withholding_tax', 'effective_from' => '2023-01-01'],
            [
                'config' => [
                    'brackets' => [
                        ['up_to' => 20833.33, 'over' => 0, 'rate' => 0, 'base_tax' => 0],
                        ['up_to' => 33332.00, 'over' => 20833.33, 'rate' => 0.15, 'base_tax' => 0],
                        ['up_to' => 66666.67, 'over' => 33332.00, 'rate' => 0.20, 'base_tax' => 1875.00],
                        ['up_to' => 166666.67, 'over' => 66666.67, 'rate' => 0.25, 'base_tax' => 8541.80],
                        ['up_to' => 666666.67, 'over' => 166666.67, 'rate' => 0.30, 'base_tax' => 33541.80],
                        ['up_to' => PHP_FLOAT_MAX, 'over' => 666666.67, 'rate' => 0.35, 'base_tax' => 183541.80],
                    ],
                ],
                'effective_to' => null,
                'is_active' => true,
            ]
        );

        // System settings
        $settings = [
            'company.name' => 'AttendFlow Demo Corp',
            'company.currency' => 'PHP',
            'payroll.day_divisor' => 26,
            'payroll.overtime_multiplier' => 1.25,
            'payroll.deduct_late' => 0,
            'payroll.deduct_undertime' => 0,
            'attendance.default_grace_minutes' => 15,
        ];
        foreach ($settings as $key => $value) {
            SystemSetting::set($key, $value, str_starts_with($key, 'payroll.') ? 'payroll' : (str_starts_with($key, 'attendance.') ? 'attendance' : 'general'));
        }
    }
}
