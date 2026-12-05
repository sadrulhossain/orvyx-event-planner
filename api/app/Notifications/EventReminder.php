<?php

namespace App\Notifications;

use App\Models\Registration;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Reminds a confirmed registrant that the event is coming up (queued), in the language they registered in. */
class EventReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Registration $registration) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $r = $this->registration->loadMissing(['event', 'ticketType']);
        $second = $r->locale !== null && $r->locale === config('locales.second');
        $pick = fn (string $en, string $bn) => $second ? $bn : $en;
        $title = $second && filled($r->event->title_2nd) ? $r->event->title_2nd : $r->event->title;
        $venue = $second && filled($r->event->venue_name_2nd) ? $r->event->venue_name_2nd : $r->event->venue_name;
        $when = $r->event->starts_at->copy()->timezone(config('events.timezone'))->locale($second ? 'bn' : 'en')->isoFormat('LLLL');
        $site = rtrim((string) config('portal.site_url'), '/');
        $path = ($second ? '/'.config('locales.second') : '').'/registration/'.$r->reference_code;

        $mail = (new MailMessage)
            ->subject($pick("Reminder: {$title}", "অনুস্মারক: {$title}"))
            ->greeting($pick("Hello {$r->name},", "প্রিয় {$r->name},"))
            ->line($pick("{$title} starts soon.", "{$title} শীঘ্রই শুরু হচ্ছে।"))
            ->line($pick('When: ', 'কখন: ').$when)
            ->line($pick('Reference code: ', 'রেফারেন্স কোড: ').$r->reference_code);

        if (filled($venue)) {
            $mail->line($pick('Venue: ', 'স্থান: ').$venue);
        }

        if ($site !== '') {
            $mail->action($pick('Open your ticket', 'আপনার টিকিট খুলুন'), $site.$path);
        }

        return $mail->line($pick('Show the QR code on your ticket at the door.', 'প্রবেশদ্বারে টিকিটের QR কোডটি দেখান।'));
    }
}
