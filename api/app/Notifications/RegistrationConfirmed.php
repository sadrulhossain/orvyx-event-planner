<?php

namespace App\Notifications;

use App\Models\Registration;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Emails the registrant their reference code and the event details (queued). Written in the language the
 * visitor registered in. A paid ticket says the registration is waiting for the organiser to confirm the payment.
 */
class RegistrationConfirmed extends Notification implements ShouldQueue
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
        $pending = $r->status === Registration::PENDING;
        $waiting = $r->status === Registration::WAITING;
        $site = rtrim((string) config('portal.site_url'), '/');
        $path = ($second ? '/'.config('locales.second') : '').'/registration/'.$r->reference_code;

        $mail = (new MailMessage)
            ->subject($pick("Your registration: {$title}", "আপনার নিবন্ধন: {$title}"))
            ->greeting($pick("Hello {$r->name},", "প্রিয় {$r->name},"))
            ->line($waiting
                ? $pick('The event is full, so you are on the waiting list. We will email you if seats open up. No seats are held yet.', 'ইভেন্টটি পূর্ণ, তাই আপনি অপেক্ষমাণ তালিকায় আছেন। আসন খালি হলে ইমেইল করা হবে। এখনও কোনো আসন সংরক্ষিত নয়।')
                : ($pending
                ? $pick('We received your registration. It will be confirmed once we have your payment.', 'আপনার নিবন্ধন পেয়েছি। পেমেন্ট নিশ্চিত হলে এটি নিশ্চিত করা হবে।')
                : $pick('Your registration is confirmed.', 'আপনার নিবন্ধন নিশ্চিত হয়েছে।')))
            ->line($pick('Reference code: ', 'রেফারেন্স কোড: ').$r->reference_code)
            ->line($pick('Event: ', 'ইভেন্ট: ').$title)
            ->line($pick('When: ', 'কখন: ').$when)
            ->line($pick('Tickets: ', 'টিকিট: ')."{$r->quantity} x ".($second && filled($r->ticketType->name_2nd) ? $r->ticketType->name_2nd : $r->ticketType->name));

        if (filled($venue)) {
            $mail->line($pick('Venue: ', 'স্থান: ').$venue);
        }

        if ($site !== '' && ! $waiting) {
            $mail->line($pick('Add it to your calendar: ', 'ক্যালেন্ডারে যোগ করুন: ').$site.'/api/registration/'.$r->reference_code.'/calendar');
        }

        if ($site !== '') {
            $mail->action($pick('View your registration', 'আপনার নিবন্ধন দেখুন'), $site.$path);
        }

        return $mail->line($pick('Please keep the reference code: you will need it at the door.', 'রেফারেন্স কোডটি সংরক্ষণ করুন: প্রবেশদ্বারে এটি লাগবে।'));
    }
}
