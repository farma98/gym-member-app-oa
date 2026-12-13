<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Jalankan auto-expire membership & pengingat H-7 / H-3 setiap hari pukul 00:05
Schedule::command('membership:process-lifecycle')
    ->dailyAt('00:05')
    ->withoutOverlapping();
