<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->foreign('work_schedule_id')->references('id')->on('work_schedules')->nullOnDelete();
        });

        Schema::table('attendance_events', function (Blueprint $table) {
            $table->foreign('kiosk_device_id')->references('id')->on('kiosk_devices')->nullOnDelete();
        });

        Schema::create('employee_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('work_schedule_id')->constrained()->cascadeOnDelete();
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'effective_from', 'effective_to']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_schedules');
        Schema::table('employees', function (Blueprint $table) {
            $table->dropForeign(['work_schedule_id']);
        });
        Schema::table('attendance_events', function (Blueprint $table) {
            $table->dropForeign(['kiosk_device_id']);
        });
    }
};
