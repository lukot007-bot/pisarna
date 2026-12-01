<?php

use Illuminate\Support\Facades\Schedule;

// Na strežniku: cron vsako minuto → php artisan schedule:run
Schedule::command('pisarna:backup')->dailyAt('02:30')->withoutOverlapping();
