<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Enquiry;
use App\Models\Event;
use App\Models\GalleryItem;
use App\Models\Registration;
use App\Models\Service;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /** Counted models. The key is the response key and the permission prefix (`<key>.view`). */
    private const COUNTED = [
        'events' => Event::class,
        'registrations' => Registration::class,
        'enquiries' => Enquiry::class,
        'services' => Service::class,
        'testimonials' => Testimonial::class,
        'team' => TeamMember::class,
        'gallery' => GalleryItem::class,
    ];

    /**
     * Upcoming published events: how many, seats booked against capacity, registrations to act on, and the next event.
     *
     * @return array<string, mixed>
     */
    private function eventsSummary(): array
    {
        $upcoming = Event::query()->where('status', Event::PUBLISHED)->where('ends_at', '>=', now());
        $ids = (clone $upcoming)->pluck('id');
        $registrations = Registration::query()->whereIn('event_id', $ids);
        $next = (clone $upcoming)->orderBy('starts_at')->first();

        return [
            'upcoming_events' => $ids->count(),
            'seats_booked' => (int) (clone $registrations)->whereIn('status', Registration::ACTIVE)->sum('quantity'),
            'seats_capacity' => (int) (clone $upcoming)->sum('capacity'),
            'pending' => (clone $registrations)->where('status', Registration::PENDING)->count(),
            'waiting' => (clone $registrations)->where('status', Registration::WAITING)->count(),
            'checked_in' => (clone $registrations)->whereNotNull('checked_in_at')->count(),
            'next_event' => $next === null ? null : [
                'id' => $next->id,
                'title' => $next->title,
                'title_2nd' => $next->title_2nd,
                'starts_at' => $next->starts_at,
                'seats_left' => $next->seatsLeft(),
            ],
        ];
    }

    /**
     * Dashboard counts
     *
     * Row counts for every module the user may view, plus unread contact messages and, for those who may view events and registrations, `events_summary`.
     * Modules the user cannot view are left out.
     */
    public function __invoke(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $counts = [];

        foreach (self::COUNTED as $key => $model) {
            if ($user->can($key.'.view')) {
                $counts[$key] = $model::query()->count();
            }
        }

        if ($user->can('contact.view')) {
            $counts['unread_messages'] = ContactMessage::query()->whereNull('read_at')->count();
        }

        if ($user->can('events.view') && $user->can('registrations.view')) {
            $counts['events_summary'] = $this->eventsSummary();
        }

        return response()->json(['data' => $counts]);
    }
}
