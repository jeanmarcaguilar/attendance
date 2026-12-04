<?php

namespace App\Console\Commands;

use App\Services\AttendanceProcessingService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class ProcessAttendanceCommand extends Command
{
    protected $signature = 'attendance:process {--date= : Date to process (YYYY-MM-DD), defaults to today}';
    protected $description = 'Evaluate attendance for all active employees (idempotent)';

    public function handle(AttendanceProcessingService $service): int
    {
        $date = $this->option('date')
            ? Carbon::parse($this->option('date'))
            : Carbon::today();

        $counts = $service->processDate($date);
        $this->info("Processed attendance for {$date->toDateString()}: ".json_encode($counts));
        return self::SUCCESS;
    }
}
