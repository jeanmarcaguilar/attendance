<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use App\Models\WorkSchedule;
use App\Services\QRCodeService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * DEMO DATA — local development only. Never run in production.
 *
 * Demo credentials:
 *   Admin : admin@attendflow.test / password123
 *   CEO   : created via `php artisan app:create-ceo`
 *   Employee (first seeded): see employees' emails e.g. juan.dela.cruz@attendflow.test / password123
 */
class DemoSeeder extends Seeder
{
    public function run(QRCodeService $qr): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('Demo seeder skipped in production.');
            return;
        }

        // Admin user
        $admin = User::firstOrCreate(['email' => 'admin@attendflow.test'], [
            'name' => 'HR Administrator',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        $admin->syncRoles(['admin']);

        // Give the admin an employee record + QR so they can clock in like staff
        if (!$admin->employee) {
            $adminEmp = Employee::create([
                'employee_no' => 'EMP-'.now()->year.'-0000',
                'first_name' => 'HR', 'last_name' => 'Administrator',
                'email' => $admin->email,
                'department_id' => Department::first()?->id,
                'position_id' => Position::first()?->id,
                'employment_type' => 'regular',
                'hire_date' => now()->subYear(),
                'employment_status' => 'active',
                'salary_type' => 'monthly',
                'salary_rate' => 0,
                'user_id' => $admin->id,
            ]);
            $qr->generateFor($adminEmp, $admin->id);
        }

        $schedule = WorkSchedule::where('code', 'RDS')->first();
        $departments = Department::pluck('id')->values();
        $positions = Position::pluck('id')->values();

        $people = [
            ['Juan', 'Dela', 'Cruz', 'juan.dela.cruz@attendflow.test'],
            ['Maria', 'Santos', 'Reyes', 'maria.santos@attendflow.test'],
            ['Jose', 'Rizal', 'Mendoza', 'jose.rizal@attendflow.test'],
            ['Ana', 'Bonifacio', 'Garcia', 'ana.bonifacio@attendflow.test'],
            ['Pedro', 'Boni', 'Lopez', 'pedro.boni@attendflow.test'],
            ['Rosa', 'Luna', 'Torres', 'rosa.luna@attendflow.test'],
            ['Miguel', 'Aguinaldo', 'Ramirez', 'miguel.aguinaldo@attendflow.test'],
            ['Elena', 'Pangilinan', 'Flores', 'elena.pangilinan@attendflow.test'],
            ['Carlos', 'Mabini', 'Santos', 'carlos.mabini@attendflow.test'],
            ['Grace', 'Lim', 'Tan', 'grace.lim@attendflow.test'],
            ['Antonio', 'Luna', 'Villar', 'antonio.luna@attendflow.test'],
            ['Bea', 'Torre', 'Castillo', 'bea.torre@attendflow.test'],
            ['Ramon', 'Magsaysay', 'Ocampo', 'ramon.magsaysay@attendflow.test'],
            ['Liza', 'Cruz', 'Navarro', 'liza.cruz@attendflow.test'],
            ['Mark', 'Del', 'Rosario', 'mark.delrosario@attendflow.test'],
        ];

        foreach ($people as $i => [$first, $middle, $last, $email]) {
            $user = User::firstOrCreate(['email' => $email], [
                'name' => "$first $middle $last",
                'password' => Hash::make('password123'),
                'is_active' => true,
            ]);
            $user->syncRoles(['employee']);

            $emp = Employee::firstOrCreate(['email' => $email], [
                'employee_no' => sprintf('EMP-%d-%04d', now()->year, $i + 1),
                'first_name' => $first,
                'middle_name' => $middle,
                'last_name' => $last,
                'email' => $email,
                'phone' => '0917'.str_pad((string) random_int(1000000, 9999999), 7, '0', STR_PAD_LEFT),
                'department_id' => $departments[$i % $departments->count()] ?? null,
                'position_id' => $positions[$i % $positions->count()] ?? null,
                'user_id' => $user->id,
                'employment_type' => 'regular',
                'hire_date' => now()->subMonths(rand(3, 36))->toDateString(),
                'employment_status' => 'active',
                'salary_type' => 'monthly',
                'salary_rate' => rand(18000, 65000),
                'work_schedule_id' => $schedule?->id,
            ]);

            if (!$emp->activeQrCode) {
                $qr->generateFor($emp, $admin->id);
            }
        }
    }
}
