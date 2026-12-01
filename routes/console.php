<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Na strežniku: cron vsako minuto → php artisan schedule:run
// Na hostingu sta exec/proc_open onemogočena, zato Schedule::command (ločen proces) ne deluje.
// Opravila poganjamo znotraj istega procesa s Schedule::call.
Schedule::call(fn () => Artisan::call('pisarna:backup'))
    ->name('nocna-varnostna-kopija')
    ->dailyAt('02:30')
    ->withoutOverlapping();
