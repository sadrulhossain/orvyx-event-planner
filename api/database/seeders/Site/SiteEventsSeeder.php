<?php

namespace Database\Seeders\Site;

use App\Models\Enquiry;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Registration;
use Carbon\CarbonImmutable;
use Database\Seeders\EventsModuleSeeder;
use Illuminate\Database\Seeder;

/**
 * Sample events (no images; add them in the admin). Invented people and venues only, fictitious phone numbers,
 * dates relative to today. Safe to run again: events are matched by slug, registrations are added once per event.
 */
class SiteEventsSeeder extends Seeder
{
    /** slug => [type, title, title_2nd, days from today, hours long, venue, venue_2nd, capacity, summary] */
    private const EVENTS = [
        'dhaka-tech-meetup' => ['conference', 'Dhaka Tech Meetup', 'ঢাকা টেক মিটআপ', 21, 6, 'Lakeview Convention Hall, Gulshan', 'লেকভিউ কনভেনশন হল, গুলশান', 120, 'A day of talks on cloud, mobile and product building by local engineers.'],
        'sylhet-wedding-fair' => ['wedding', 'Sylhet Wedding Fair', 'সিলেট বিবাহ মেলা', 35, 8, 'Surma Garden Club, Sylhet', 'সুরমা গার্ডেন ক্লাব, সিলেট', 300, 'Decor, catering, photography and venues from over forty wedding vendors.'],
        'corporate-annual-dinner' => ['corporate', 'Corporate Annual Dinner', 'কর্পোরেট বার্ষিক নৈশভোজ', 14, 4, 'Padma Ballroom, Motijheel', 'পদ্মা বলরুম, মতিঝিল', 80, 'An evening of awards, music and dinner for partner companies.'],
        'rafi-birthday-bash' => ['birthday', 'Rafi\'s 30th Birthday Bash', 'রফির ৩০তম জন্মদিনের উৎসব', 9, 5, 'Rooftop Lounge, Dhanmondi', 'রুফটপ লাউঞ্জ, ধানমন্ডি', 40, 'A private celebration with live music and a barbecue dinner.'],
        'chattogram-startup-pitch-day' => ['conference', 'Chattogram Startup Pitch Day', 'চট্টগ্রাম স্টার্টআপ পিচ ডে', 60, 7, 'Port City Innovation Hub', 'পোর্ট সিটি ইনোভেশন হাব', 60, 'Twelve early-stage founders pitch to a panel of investors.'],
        'old-dhaka-food-festival' => ['corporate', 'Old Dhaka Food Festival', 'পুরান ঢাকা খাদ্য উৎসব', 0, 10, 'Ahsan Manzil Lawn, Old Dhaka', 'আহসান মঞ্জিল লন, পুরান ঢাকা', 90, 'A day of street food, cooking demos and live folk music. Running today.'],
        'spring-music-night' => ['corporate', 'Spring Music Night', 'বসন্ত সংগীত সন্ধ্যা', -40, 4, 'Bangabandhu Cultural Centre, Dhaka', 'বঙ্গবন্ধু সাংস্কৃতিক কেন্দ্র, ঢাকা', 150, 'Folk and fusion bands on one stage.'],
        'charity-gala-night' => ['corporate', 'Charity Gala Night', 'দাতব্য গালা নাইট', -75, 4, 'Riverside Resort, Narayanganj', 'রিভারসাইড রিসোর্ট, নারায়ণগঞ্জ', 100, 'A fundraising dinner for rural school libraries.'],
    ];

    private const NAMES = [
        'Rahim Uddin', 'Karim Hossain', 'Salma Akter', 'Nusrat Jahan', 'Tanvir Ahmed', 'Farhana Yasmin', 'Imran Chowdhury', 'Sadia Rahman',
        'Mahbub Alam', 'Shirin Sultana', 'Arif Hasan', 'Tahmina Khatun', 'Jahid Islam', 'Mim Akter', 'Sabbir Hossain', 'Lutfa Begum',
        'Nasir Uddin', 'Rokeya Sultana', 'Anik Das', 'Moushumi Roy',
    ];

    private const SPEAKERS = [
        ['Dr. Anwar Hossain', 'ড. আনোয়ার হোসেন', 'Head of Engineering'],
        ['Nusrat Jahan', 'নুসরাত জাহান', 'Product Lead'],
        ['Tanvir Ahmed', 'তানভীর আহমেদ', 'Cloud Architect'],
        ['Farhana Yasmin', 'ফারহানা ইয়াসমিন', 'Founder'],
        ['Imran Chowdhury', 'ইমরান চৌধুরী', 'Security Engineer'],
        ['Sadia Rahman', 'সাদিয়া রহমান', 'Design Director'],
    ];

    public function run(): void
    {
        $this->call(EventsModuleSeeder::class);
        mt_srand(2026);
        $today = CarbonImmutable::today(config('events.timezone'));

        foreach (self::EVENTS as $slug => [$type, $title, $title2, $days, $hours, $venue, $venue2, $capacity, $summary]) {
            // 10:00 on the event's day in the event timezone, stored in UTC.
            $start = $today->addDays($days)->setTime(10, 0)->utc();
            $event = Event::query()->updateOrCreate(['slug' => $slug], [
                'event_type_id' => EventType::query()->where('slug', $type)->value('id'),
                'title' => $title,
                'title_2nd' => $title2,
                'summary' => $summary,
                'description' => "<p>{$summary}</p><p>Doors open one hour before the start. Please bring your reference code.</p>",
                'starts_at' => $start,
                'ends_at' => $start->addHours($hours),
                'venue_name' => $venue,
                'venue_name_2nd' => $venue2,
                'venue_map_url' => 'https://maps.example.test/?q='.urlencode($venue),
                'capacity' => $capacity,
                'status' => Event::PUBLISHED,
            ]);

            if ($event->ticketTypes()->exists()) {
                continue;
            }

            $this->addTickets($event);

            if ($type === 'conference') {
                $this->addProgramme($event, $start);
            }

            // Events that have started (past ones and the one running today) get some check-in marks.
            $this->addRegistrations($event, $days <= 0);
        }

        $this->addEnquiries();
    }

    private function addEnquiries(): void
    {
        $rows = [
            ['Salma Akter', '01811111111', 'wedding', 120, 40, 'A reception for 150 guests, outdoors if possible, with a Bengali menu.'],
            ['Mahbub Alam', '01922222222', 'corporate', 60, 25, 'Our yearly sales conference: two days, 120 people, with a venue that has rooms for breakouts.'],
            ['Shirin Sultana', '01733333333', 'birthday', 21, 8, 'A surprise 50th birthday for my mother, about 40 relatives, home-style food.'],
            ['Jahid Islam', '01644444444', 'conference', 90, 70, 'A one-day developer meetup in Rajshahi, 200 seats, speakers already confirmed.'],
        ];
        $budgets = [450000, 900000, 120000, 350000];

        foreach ($rows as $i => [$name, $phone, $type, $days, $guests, $message]) {
            Enquiry::query()->firstOrCreate(['phone' => $phone], [
                'name' => $name,
                'email' => strtolower(str_replace(' ', '.', $name)).'@example.test',
                'event_type_id' => EventType::query()->where('slug', $type)->value('id'),
                'event_date' => now()->addDays($days)->toDateString(),
                'guests' => $guests * 3,
                'budget' => $budgets[$i],
                'message' => $message,
                'status' => $i === 3 ? Enquiry::CLOSED : ($i === 2 ? Enquiry::CONTACTED : Enquiry::NEW),
            ]);
        }
    }

    private function addTickets(Event $event): void
    {
        $tiers = [
            ['General', 'সাধারণ', 1000, 0.6],
            ['VIP', 'ভিআইপি', 3500, 0.15],
            ['Student', 'শিক্ষার্থী', 400, 0.2],
            ['Complimentary', 'আমন্ত্রণ', 0, 0.05],
        ];

        foreach ($tiers as $i => [$name, $name2, $price, $share]) {
            $event->ticketTypes()->create([
                'name' => $name,
                'name_2nd' => $name2,
                'price' => $price,
                'quantity' => max(2, (int) round($event->capacity * $share)),
                'sales_end_at' => $event->starts_at->subHour(),
                'sort_order' => ($i + 1) * 10,
            ]);
        }
    }

    private function addProgramme(Event $event, CarbonImmutable $start): void
    {
        $speakers = [];

        foreach (self::SPEAKERS as $i => [$name, $name2, $role]) {
            $speakers[] = $event->speakers()->create([
                'name' => $name, 'name_2nd' => $name2, 'role' => $role,
                'bio' => "{$name} works as {$role} and has spoken at community events across Bangladesh.",
                'sort_order' => ($i + 1) * 10,
            ]);
        }

        $topics = ['Opening keynote', 'Scaling a small API', 'Mobile-first design', 'Cloud costs without surprises', 'Security basics for startups', 'Lightning talks', 'Panel: hiring in Dhaka', 'Closing remarks'];

        foreach ($topics as $i => $topic) {
            $from = $start->addMinutes($i * 45);
            $event->sessions()->create([
                'title' => $topic,
                'speaker_id' => $speakers[$i % count($speakers)]->id,
                'starts_at' => $from,
                'ends_at' => $from->addMinutes(40),
                'room' => $i % 2 === 0 ? 'Main hall' : 'Room B',
            ]);
        }
    }

    /** About 70% of the capacity with a natural mix of statuses; past events get checked-in marks. */
    private function addRegistrations(Event $event, bool $past): void
    {
        $tickets = $event->ticketTypes()->get();
        $left = (int) round($event->capacity * 0.7);
        $taken = [];

        for ($i = 0; $left > 0 && $i < 40; $i++) {
            $ticket = $tickets[mt_rand(0, $tickets->count() - 1)];
            $quantity = min($left, mt_rand(1, 3));
            $roll = mt_rand(1, 100);
            $status = match (true) {
                $roll <= 10 => Registration::CANCELLED,
                $ticket->isFree() || $roll <= 70 => Registration::CONFIRMED,
                default => Registration::PENDING,
            };

            if ($status !== Registration::CANCELLED) {
                // Never book more than the ticket type holds.
                if (($taken[$ticket->id] ?? 0) + $quantity > $ticket->quantity) {
                    continue;
                }

                $taken[$ticket->id] = ($taken[$ticket->id] ?? 0) + $quantity;
                $left -= $quantity;
            }

            $name = self::NAMES[mt_rand(0, count(self::NAMES) - 1)];

            Registration::query()->create([
                'event_id' => $event->id,
                'ticket_type_id' => $ticket->id,
                'reference_code' => Registration::newReferenceCode(),
                'name' => $name,
                'phone' => '017'.mt_rand(10000000, 99999999),
                'email' => strtolower(str_replace(' ', '.', $name)).mt_rand(1, 99).'@example.test',
                'quantity' => $quantity,
                'status' => $status,
                'checked_in_at' => $past && $status === Registration::CONFIRMED && mt_rand(1, 100) <= 85 ? $event->starts_at->addMinutes(mt_rand(-30, 20)) : null,
            ]);
        }
    }
}
