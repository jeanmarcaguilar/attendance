# AttendFlow

Smart Office Attendance, Employee Management & Payroll Management System — Laravel 12 + MySQL + Blade/Tailwind.

Three roles: **CEO**, **Admin/HR**, **Employee**. QR-based attendance, automated absence detection, leave/overtime workflows, Philippine payroll engine (SSS/PhilHealth/Pag-IBIG/WHT), payslip PDFs, and reports.

## Requirements

- PHP 8.2+, Composer 2, MySQL/MariaDB (XAMPP works)
- Extensions: `gd`, `mbstring`, `openssl`, `pdo_mysql`, `fileinfo`, `zip`

## Install (Windows + XAMPP)

```bat
cd C:\xampp\htdocs\Attendanc
composer install
copy .env.example .env
php artisan key:generate
```

Create database `attendflow` in phpMyAdmin (or `mysql -u root -e "CREATE DATABASE attendflow"`), then:

```bat
php artisan migrate --seed
php artisan app:create-ceo --name="CEO Name" --email=ceo@company.com --password=YourStrongPassword
php artisan serve
```

Open http://localhost:8000

## Demo credentials (development only — never use in production)

| Role     | Email                          | Password      |
|----------|--------------------------------|---------------|
| CEO      | ceo@attendflow.test            | (set via create-ceo) |
| Admin    | admin@attendflow.test          | password123   |
| Employee | juan.dela.cruz@attendflow.test | password123   |

All 15 demo employees share `password123` (see `database/seeders/DemoSeeder.php`).

## Scheduler (required for auto-absence)

`routes/console.php` runs `attendance:process` every 15 minutes. On Windows, create a Task Scheduler task:

```
Program: C:\xampp\php\php.exe
Arguments: C:\xampp\htdocs\Attendanc\artisan schedule:run
Start in: C:\xampp\htdocs\Attendanc
Trigger: every 1 minute, run whether user is logged on or not
```

For dev, `php artisan schedule:work` also works.

## Queue worker (optional)

```bat
php artisan queue:work
```

## Testing

```bat
php artisan test
```

## Key commands

| Command | Purpose |
|---|---|
| `php artisan app:create-ceo` | Create first CEO (blocked once a CEO exists) |
| `php artisan attendance:process` | Evaluate attendance / auto-absence (idempotent) |
| `php artisan schedule:run` | Run due scheduled tasks |

## Structure

- `app/Services/` — AttendanceService, AttendanceProcessingService, PayrollService, QRCodeService, AuditService
- `app/Http/Controllers/` — role-grouped: `Admin/`, `Ceo/`, `Employee/`, `Auth/`
- `resources/views/` — `layouts/app`, `ceo/`, `admin/`, `employee/`, `attendance/`, `payslip/`, `pdf/`
- Statutory rates are effective-dated in `statutory_contribution_rates` — update via seeders/migrations for new years, never hardcode.

## Notes

- Money uses `decimal` columns; never float arithmetic for payroll.
- Payroll workflow: Draft → Pending Approval → Approved → Released → Locked. Adjustments after lock require the authorized adjustment process.
- QR payload contains only an opaque token (`ATTENDFLOW:<token>`) — no personal data.
- Employees can only see their own attendance, leave, QR, and payslips (enforced server-side).
