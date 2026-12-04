<?php

namespace App\Notifications;

use App\Models\Enquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Emails the planner about a new custom-event enquiry (queued; replies go to the sender when they gave an email). */
class NewEnquiry extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Enquiry $enquiry) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $e = $this->enquiry->loadMissing('type');

        $mail = (new MailMessage)
            ->subject('New event enquiry from '.$e->name)
            ->line("From: {$e->name}, {$e->phone}".($e->email ? " <{$e->email}>" : ''))
            ->line('Type: '.($e->event_type_id ? $e->type->name : 'not given'))
            ->line('Date: '.($e->event_date?->toFormattedDateString() ?? 'not given').'   Guests: '.($e->guests ?? 'not given').'   Budget (BDT): '.($e->budget ?? 'not given'))
            ->line($e->message);

        if ($e->email) {
            $mail->replyTo($e->email, $e->name);
        }

        return $mail;
    }
}
