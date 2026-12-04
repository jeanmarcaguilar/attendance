<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('employee_no')->unique();
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->string('photo_path')->nullable();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('position_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('employment_type')->default('regular'); // regular, probationary, contractual, part_time
            $table->date('hire_date')->nullable();
            $table->string('employment_status')->default('active'); // active, inactive, resigned, terminated
            $table->string('salary_type')->default('monthly'); // monthly, daily, hourly
            $table->decimal('salary_rate', 12, 2)->default(0);
            $table->decimal('daily_rate', 12, 2)->nullable();
            $table->unsignedBigInteger('work_schedule_id')->nullable(); // FK added in later migration
            $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_phone')->nullable();
            $table->string('sss_number')->nullable();
            $table->string('philhealth_number')->nullable();
            $table->string('pagibig_number')->nullable();
            $table->string('tin')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['department_id', 'employment_status']);
            $table->index('employee_no');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
