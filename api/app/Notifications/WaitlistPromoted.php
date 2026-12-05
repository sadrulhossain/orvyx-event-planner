<?php

namespace App\Notifications;

use App\Models\Registration;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Emails a person from the waiting list that seats opened up (queued), in the language they registered in. */
class WaitlistPromoted extends Notification implements ShouldQueue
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
        $r = $this->registration->loadMissing(['event']);
        $second = $r->locale !== null && $r->locale === config('locales.second');
        $pick = fn (string $en, string $bn) => $second ? $bn : $en;
        $title = $second && filled($r->event->title_2nd) ? $r->event->title_2nd : $r->event->title;
        $pending = $r->status === Registration::PENDING;
        $site = rtrim((string) config('portal.site_url'), '/');
        $path = ($second ? '/'.config('locales.second') : '').'/registration/'.$r->reference_code;

        $mail = (new MailMessage)
            ->subject($pick("A seat opened up: {$title}", "আসন খালি হয়েছে: {$title}"))
            ->greeting($pick("Good news, {$r->name}!", "সুসংবাদ, {$r->name}!"))
            ->line($pending
                ? $pick('Seats opened up and your registration moved off the waiting list. It will be confirmed once we have your payment.', 'আসন খালি হয়েছে এবং আপনার নিবন্ধন অপেক্ষমাণ তালিকা থেকে সরেছে। পেমেন্ট নিশ্চিত হলে এটি নিশ্চিত করা হবে।')
                : $pick('Seats opened up and your registration is now confirmed.', 'আসন খালি হয়েছে এবং আপনার নিবন্ধন এখন নিশ্চিত।'))
            ->line($pick('Reference code: ', 'রেফারেন্স কোড: ').$r->reference_code);

        if ($site !== '') {
            $mail->action($pick('View your registration', 'আপনার নিবন্ধন দেখুন'), $site.$path);
        }

        return $mail;
    }
}
