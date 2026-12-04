<?php

namespace Tests\Feature;

use App\Models\AttendanceEvent;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EmployeeQrCode;
use App\Models\Position;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AttendanceScanTest extends TestCase
{
    use RefreshDatabase;

    private function makeEmployee(): Employee
    {
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $user = User::create(['name' => 'Emp', 'email' => 'e@t.com', 'password' => Hash::make('x'), 'is_active' => true]);
        $user->assignRole('employee');
        $dept = Department::create(['name' => 'Ops', 'code' => 'OPS']);
        $pos = Position::create(['title' => 'Staff', 'code' => 'STF']);
        $sched = WorkSchedule::create([
            'name' => 'Day Shift', 'code' => 'DAY',
            'start_time' => '08:00', 'end_time' => '17:00',
            'break_start' => '12:00', 'break_end' => '13:00',
            'break_minutes' => 60, 'grace_period_minutes' => 15,
            'absence_cutoff' => '10:00', 'working_days' => [1,2,3,4,5],
        ]);
        return Employee::create([
            'user_id' => $user->id, 'employee_no' => 'EMP001',
            'first_name' => 'Test', 'last_name' => 'User',
            'email' => 'e@t.com', 'department_id' => $dept->id,
            'position_id' => $pos->id, 'employment_type' => 'regular',
            'hire_date' => now()->subMonth(),
            'employment_status' => 'active', 'salary_type' => 'monthly',
            'salary_rate' => 30000, 'work_schedule_id' => $sched->id,
        ]);
    }

    private function kiosk(): User
    {
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $u = User::create(['name' => 'Kiosk', 'email' => 'k@t.com', 'password' => Hash::make('x'), 'is_active' => true]);
        $u->assignRole('admin');
        return $u;
    }

    private function qrFor(Employee $emp, string $token = 'tok123', bool $active = true): EmployeeQrCode
    {
        return EmployeeQrCode::create([
            'employee_id' => $emp->id, 'token' => $token,
            'is_active' => $active, 'created_by' => 1,
        ]);
    }

    public function test_valid_qr_scan_creates_time_in(): void
    {
        $emp = $this->makeEmployee();
        $qr = $this->qrFor($emp);
        $res = $this->actingAs($this->kiosk())->postJson('/admin/scanner/scan', [
            'token' => $qr->payload(),
        ]);
        $res->assertOk()->assertJson(['success' => true]);
        $this->assertDatabaseHas('attendance_events', ['employee_id' => $emp->id, 'event_type' => 'time_in']);
    }

    public function test_invalid_qr_rejected(): void
    {
        $this->actingAs($this->kiosk())->postJson('/admin/scanner/scan', [
            'token' => 'bogus-token',
        ])->assertStatus(422)->assertJson(['success' => false]);
    }

    public function test_revoked_qr_rejected(): void
    {
        $emp = $this->makeEmployee();
        $qr = $this->qrFor($emp, 'tok999', false);
        $this->actingAs($this->kiosk())->postJson('/admin/scanner/scan', [
            'token' => $qr->token,
        ])->assertStatus(422);
    }

    public function test_completed_attendance_rejects_further_scans(): void
    {
        $emp = $this->makeEmployee();
        $qr = $this->qrFor($emp, 'tokdup');
        $kiosk = $this->kiosk();
        $this->actingAs($kiosk)->postJson('/admin/scanner/scan', ['token' => $qr->token]); // time in
        $this->actingAs($kiosk)->postJson('/admin/scanner/scan', ['token' => $qr->token]); // time out
        $this->actingAs($kiosk)->postJson('/admin/scanner/scan', ['token' => $qr->token])
            ->assertStatus(422);
    }

    public function test_second_scan_records_time_out(): void
    {
        $emp = $this->makeEmployee();
        $qr = $this->qrFor($emp, 'tokout');
        $kiosk = $this->kiosk();
        $this->actingAs($kiosk)->postJson('/admin/scanner/scan', ['token' => $qr->token]);
        $res = $this->actingAs($kiosk)->postJson('/admin/scanner/scan', ['token' => $qr->token]);
        $res->assertOk()->assertJson(['success' => true]);
        $this->assertDatabaseHas('attendance_events', ['employee_id' => $emp->id, 'event_type' => 'time_out']);
    }

    public function test_guest_cannot_scan(): void
    {
        $this->postJson('/admin/scanner/scan', ['token' => 'x'])->assertUnauthorized();
    }

    public function test_employee_cannot_scan(): void
    {
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $u = User::create(['name' => 'E', 'email' => 'e2@t.com', 'password' => Hash::make('x'), 'is_active' => true]);
        $u->assignRole('employee');
        $this->actingAs($u)->postJson('/admin/scanner/scan', ['token' => 'x'])->assertForbidden();
    }
}
