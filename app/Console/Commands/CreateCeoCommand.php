<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Spatie\Permission\Models\Role;

class CreateCeoCommand extends Command
{
    protected $signature = 'app:create-ceo
                            {--name= : CEO full name}
                            {--email= : CEO email}
                            {--password= : CEO password (use interactively for secure entry)}';
    protected $description = 'Create the initial CEO / company owner account (only works when no CEO exists)';

    public function handle(): int
    {
        if (User::role('ceo')->exists()) {
            $this->error('A CEO account already exists. This command can only create the first CEO.');
            return self::FAILURE;
        }

        Role::findOrCreate('ceo');

        $interactive = $this->input->isInteractive();
        $data = [
            'name' => $this->option('name') ?? ($interactive ? $this->ask('CEO full name') : null),
            'email' => $this->option('email') ?? ($interactive ? $this->ask('CEO email') : null),
            'password' => $this->option('password') ?? ($interactive ? $this->secret('CEO password') : null),
            'password_confirmation' => $this->option('password') ?? ($interactive ? $this->secret('Confirm password') : null),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'confirmed', PasswordRule::min(10)->mixedCase()->numbers()->symbols()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }
            return self::FAILURE;
        }

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'is_active' => true,
        ]);
        $user->assignRole('ceo');

        // Give the CEO an employee record + QR code so they can clock in like staff
        try {
            $nameParts = preg_split('/\s+/', trim($data['name']));
            $employee = \App\Models\Employee::create([
                'employee_no' => sprintf('EMP-%d-%04d', now()->year, \App\Models\Employee::withTrashed()->count() + 1),
                'first_name' => $nameParts[0] ?? 'CEO',
                'last_name' => implode(' ', array_slice($nameParts, 1)) ?: 'Owner',
                'email' => $data['email'],
                'department_id' => \App\Models\Department::first()?->id,
                'position_id' => \App\Models\Position::first()?->id,
                'employment_type' => 'regular',
                'hire_date' => now()->subYear(),
                'employment_status' => 'active',
                'salary_type' => 'monthly',
                'salary_rate' => 0,
                'work_schedule_id' => \App\Models\WorkSchedule::first()?->id,
                'user_id' => $user->id,
            ]);
            app(\App\Services\QRCodeService::class)->generateFor($employee, $user->id);
            $this->info('Employee record and QR code created for the CEO.');
        } catch (\Throwable $e) {
            $this->warn('CEO created, but employee record/QR setup failed: '.$e->getMessage());
        }

        $this->info("CEO account created: {$user->email}");
        return self::SUCCESS;
    }
}
