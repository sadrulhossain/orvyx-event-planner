<?php

namespace Database\Seeders;

use App\Models\EventType;

/** Events, event types, speakers, sessions, ticket types and registrations: permissions, menus, grants and the four default event types. */
class EventsModuleSeeder extends ModuleSeeder
{
    /** slug => [name, name_2nd] */
    private const TYPES = [
        'wedding' => ['Wedding', 'বিবাহ'],
        'corporate' => ['Corporate', 'কর্পোরেট'],
        'birthday' => ['Birthday', 'জন্মদিন'],
        'conference' => ['Conference', 'সম্মেলন'],
    ];

    protected function permissions(): array
    {
        $crud = fn (string $module) => array_map(fn (string $action) => "{$module}.{$action}", ['view', 'create', 'update', 'delete']);

        return [
            ...$crud('event_types'), ...$crud('events'), ...$crud('speakers'), ...$crud('sessions'), ...$crud('ticket_types'),
            'registrations.view', 'registrations.update', 'registrations.export',
            'enquiries.view', 'enquiries.update', 'enquiries.delete',
        ];
    }

    protected function menus(): array
    {
        return [
            ['title' => 'Events', 'sort' => 10, 'children' => [
                ['title' => 'Events', 'permission' => 'events.view', 'path' => '/events', 'icon' => 'calendar', 'sort' => 10],
                ['title' => 'Registrations', 'permission' => 'registrations.view', 'path' => '/registrations', 'icon' => 'users', 'sort' => 20],
                ['title' => 'Check-in', 'permission' => 'registrations.update', 'path' => '/check-in', 'icon' => 'check', 'sort' => 25],
                ['title' => 'Enquiries', 'permission' => 'enquiries.view', 'path' => '/enquiries', 'icon' => 'mail', 'sort' => 27],
                ['title' => 'Event types', 'permission' => 'event_types.view', 'path' => '/event-types', 'icon' => 'tag', 'sort' => 30],
            ]],
        ];
    }

    protected function grants(): array
    {
        return [
            'admin' => $this->permissions(),
            // Staff work the door: see events and registrations, confirm, cancel and check people in.
            'staff' => ['events.view', 'registrations.view', 'registrations.update'],
        ];
    }

    public function run(): void
    {
        parent::run();

        $order = 0;

        foreach (self::TYPES as $slug => [$name, $name2]) {
            // firstOrCreate: re-seeding never overwrites what an admin edited.
            EventType::query()->firstOrCreate(['slug' => $slug], ['name' => $name, 'name_2nd' => $name2, 'sort_order' => $order += 10]);
        }
    }
}
