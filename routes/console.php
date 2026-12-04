<?php

use Illuminate\Support\Facades\Schedule;

// Evaluate attendance every 15 minutes (idempotent)
Schedule::command('attendance:process')->everyFifteenMinutes()->withoutOverlapping();
