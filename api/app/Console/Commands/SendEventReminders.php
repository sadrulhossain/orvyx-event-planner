<?php

namespace App\Console\Commands;

use App\Models\Registration;
use App\Notifications\EventReminder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class SendEventReminders extends Command
{
    protected $signature = 'events:send-reminders';

    protected $description = 'Email confirmed registrants whose event starts within the reminder window (once each)';

    public function handle(): int
    {
        $until = now()->addHours((int) config('events.reminder_hours'));
        $sent = 0;

        Registration::query()
            ->where('status', Registration::CONFIRMED)
            ->whereNull('reminded_at')
            ->whereHas('event', fn ($q) => $q->where('status', 'published')->where('starts_at', '>', now())->where('starts_at', '<=', $until))
            ->with(['event', 'ticketType'])
            ->orderBy('id')
            ->chunkById(100, function ($registrations) use (&$sent): void {
                foreach ($registrations as $registration) {
                    Notification::route('mail', $registration->email)->notify(new EventReminder($registration));
                    $registration->forceFill(['reminded_at' => now()])->save();
                    $sent++;
                }
            });

        $this->info("Reminders queued: {$sent}");

        return self::SUCCESS;
    }
}
