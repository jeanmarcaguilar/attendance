<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Holiday;
use App\Models\LeaveType;
use App\Models\Position;
use App\Models\WorkSchedule;
use Illuminate\Database\Seeder;

class OrganizationSeeder extends Seeder
{
    public function run(): void
    {
        $departments = ['Human Resources', 'Finance', 'Operations', 'Information Technology', 'Sales & Marketing'];
        foreach ($departments as $i => $name) {
            Department::firstOrCreate(['name' => $name], [
                'code' => 'DEPT-'.str_pad($i + 1, 2, '0', STR_PAD_LEFT),
                'is_active' => true,
            ]);
        }

        $positions = ['Chief Executive Officer', 'HR Manager', 'Accountant', 'Software Developer', 'Operations Staff', 'Sales Associate', 'Admin Assistant'];
        foreach ($positions as $i => $title) {
            Position::firstOrCreate(['title' => $title], [
                'code' => 'POS-'.str_pad($i + 1, 2, '0', STR_PAD_LEFT),
                'is_active' => true,
            ]);
        }

        // Default 8AM-5PM schedule, Mon-Fri, 1hr break, 15min grace, cutoff 10AM
        WorkSchedule::firstOrCreate(['name' => 'Regular Day Shift'], [
            'code' => 'RDS',
            'start_time' => '08:00',
            'end_time' => '17:00',
            'break_start' => '12:00',
            'break_end' => '13:00',
            'break_minutes' => 60,
            'grace_period_minutes' => 15,
            'absence_cutoff' => '10:00',
            'working_days' => [1, 2, 3, 4, 5],
            'is_overnight' => false,
            'shift_type' => 'regular',
            'is_active' => true,
        ]);

        WorkSchedule::firstOrCreate(['name' => 'Night Shift'], [
            'code' => 'NS',
            'start_time' => '22:00',
            'end_time' => '06:00',
            'break_minutes' => 60,
            'grace_period_minutes' => 15,
            'absence_cutoff' => '00:00',
            'working_days' => [1, 2, 3, 4, 5],
            'is_overnight' => true,
            'shift_type' => 'night',
            'is_active' => true,
        ]);

        // Philippine holidays for current year (non-recurring entries; admins can edit)
        $year = now()->year;
        $phHolidays = [
            ['New Year\'s Day', "{$year}-01-01", 'regular'],
            ['Araw ng Kagitingan', "{$year}-04-09", 'regular'],
            ['Labor Day', "{$year}-05-01", 'regular'],
            ['Independence Day', "{$year}-06-12", 'regular'],
            ['National Heroes Day', "{$year}-08-25", 'regular'],
            ['All Saints Day', "{$year}-11-01", 'special'],
            ['Bonifacio Day', "{$year}-11-30", 'regular'],
            ['Christmas Day', "{$year}-12-25", 'regular'],
            ['Rizal Day', "{$year}-12-30", 'regular'],
        ];
        foreach ($phHolidays as [$name, $date, $type]) {
            Holiday::firstOrCreate(['name' => $name, 'date' => $date], [
                'type' => $type, 'is_paid' => true, 'is_active' => true,
            ]);
        }

        $leaveTypes = [
            ['Vacation Leave', 'VL', true, 15, false, false],
            ['Sick Leave', 'SL', true, 15, false, true],
            ['Emergency Leave', 'EL', true, 3, false, false],
            ['Unpaid Leave', 'UL', false, 0, false, false],
            ['Maternity Leave', 'ML', true, 105, true, true],
            ['Paternity Leave', 'PL', true, 7, true, false],
        ];
        foreach ($leaveTypes as [$name, $code, $paid, $credits, $ceo, $attach]) {
            LeaveType::firstOrCreate(['code' => $code], [
                'name' => $name, 'is_paid' => $paid, 'annual_credits' => $credits,
                'requires_approval_ceo' => $ceo, 'requires_attachment' => $attach, 'is_active' => true,
            ]);
        }
    }
}
