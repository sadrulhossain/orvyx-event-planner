<?php

namespace App\Services;

use App\Models\Registration;

/** Builds an iCalendar (RFC 5545) file with the one event a registration is for. */
class IcsCalendar
{
    public function forRegistration(Registration $registration): string
    {
        $event = $registration->event;
        $second = $registration->locale !== null && $registration->locale === config('locales.second');
        $pick = fn (string $field): string => (string) ($second && filled($event->{$field.'_2nd'}) ? $event->{$field.'_2nd'} : $event->{$field});
        $site = rtrim((string) config('portal.site_url'), '/');
        $url = $site !== '' ? $site.($second ? '/'.config('locales.second') : '').'/events/'.$event->slug : '';
        $location = trim(implode(', ', array_filter([$pick('venue_name'), $pick('venue_address')], 'filled')));
        $host = parse_url($site, PHP_URL_HOST) ?: 'events.local';

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Orvyx Event Planner//Events//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:'.$registration->reference_code.'@'.$host,
            'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
            'DTSTART:'.$event->starts_at->copy()->utc()->format('Ymd\THis\Z'),
            'DTEND:'.$event->ends_at->copy()->utc()->format('Ymd\THis\Z'),
            'SUMMARY:'.$this->escape($pick('title')),
        ];

        if ($location !== '') {
            $lines[] = 'LOCATION:'.$this->escape($location);
        }

        $lines[] = 'DESCRIPTION:'.$this->escape('Reference code: '.$registration->reference_code);

        if ($url !== '') {
            $lines[] = 'URL:'.$url;
        }

        $lines[] = 'END:VEVENT';
        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", array_map($this->fold(...), $lines))."\r\n";
    }

    private function escape(string $text): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n", "\r"], ['\\', '\;', '\,', '\n', '\n', '\n'], $text);
    }

    /** Lines longer than 75 bytes continue on the next line after a space (never splitting a multibyte character). */
    private function fold(string $line): string
    {
        $out = [];

        while (strlen($line) > 75) {
            $part = mb_strcut($line, 0, 75, 'UTF-8');
            $out[] = $part;
            $line = ' '.substr($line, strlen($part));
        }

        $out[] = $line;

        return implode("\r\n", $out);
    }
}
