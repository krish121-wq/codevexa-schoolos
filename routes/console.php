<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('attendance:dispatch-absence-alerts')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

Schedule::command('notices:dispatch-scheduled')
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::command('fees:send-reminders')
    ->dailyAt('09:00')
    ->withoutOverlapping();

Schedule::command('fees:generate-invoices')
    ->monthlyOn(1, '06:00')
    ->withoutOverlapping();

Schedule::command('schoolos:dpdp-purge')
    ->dailyAt('02:00')
    ->withoutOverlapping();

Schedule::command('schoolos:backup')
    ->dailyAt('03:00')
    ->withoutOverlapping();
