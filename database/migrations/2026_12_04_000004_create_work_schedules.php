<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('code')->nullable()->unique();
            $table->time('start_time');
            $table->time('end_time');
            $table->time('break_start')->nullable();
            $table->time('break_end')->nullable();
            $table->unsignedSmallInteger('break_minutes')->default(60);
            $table->unsignedSmallInteger('grace_period_minutes')->default(15);
            $table->time('absence_cutoff')->nullable(); // time after which no time-in => absent
            $table->json('working_days')->nullable(); // [1..7] ISO days (1=Mon..7=Sun)
            $table->boolean('is_overnight')->default(false);
            $table->string('shift_type')->default('regular'); // regular, night
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('work_schedules');
    }
};
