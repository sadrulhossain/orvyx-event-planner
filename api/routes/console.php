<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Reminder emails for events starting within EVENTS_REMINDER_HOURS (each registration is reminded once).
Schedule::command('events:send-reminders')->hourly()->withoutOverlapping();
