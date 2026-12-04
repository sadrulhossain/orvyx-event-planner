<?php

use App\Models\Event;
use App\Models\EventType;
use App\Models\TicketType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');

/**
 * Create a user holding a role with the given permissions and authenticate as it on the api guard.
 *
 * @param  list<string>  $permissions
 */
function actingAsRole(string $role, array $permissions = []): User
{
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $role = Role::findOrCreate($role, 'api');

    foreach ($permissions as $name) {
        $role->givePermissionTo(Permission::findOrCreate($name, 'api'));
    }

    $user = User::factory()->create()->assignRole($role);

    Passport::actingAs($user, [], 'api');

    return $user;
}

/** A published upcoming event of the first type with one ticket type. */
function makeEvent(array $event = [], array $ticket = []): Event
{
    $type = EventType::query()->firstOrCreate(['slug' => 'conference'], ['name' => 'Conference']);

    $event = Event::query()->create([
        'event_type_id' => $type->id,
        'title' => 'Tech Meetup',
        'slug' => 'tech-meetup-'.fake()->unique()->numberBetween(1, 99999),
        'starts_at' => now()->addDays(10),
        'ends_at' => now()->addDays(10)->addHours(4),
        'capacity' => 10,
        'status' => Event::PUBLISHED,
        ...$event,
    ]);

    $event->ticketTypes()->create(['name' => 'General', 'price' => 0, 'quantity' => 10, ...$ticket]);

    return $event->load('ticketTypes');
}

function ticketOf(Event $event): TicketType
{
    return $event->ticketTypes->first();
}

function registrationPayload(Event $event, array $overrides = []): array
{
    return [
        'ticket_type_id' => ticketOf($event)->id,
        'name' => 'Rahim Uddin',
        'phone' => '+8801700000000',
        'email' => 'rahim@example.test',
        'quantity' => 1,
        ...$overrides,
    ];
}
