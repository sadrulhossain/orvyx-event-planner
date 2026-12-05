<?php

use App\Models\Registration;
use Illuminate\Support\Facades\DB;

/** Counts the queries of one request. */
function queriesOf(callable $request): int
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    $request();

    return count(DB::getQueryLog());
}

it('lists events with the same number of queries however many events there are, and right seat counts', function () {
    $first = makeEvent(['slug' => 'e1', 'capacity' => 10], ['quantity' => 10]);
    Registration::query()->create([
        'event_id' => $first->id, 'ticket_type_id' => ticketOf($first)->id, 'reference_code' => Registration::newReferenceCode(),
        'name' => 'A', 'phone' => '+8801700000000', 'email' => 'a@example.test', 'quantity' => 4, 'status' => Registration::CONFIRMED,
    ]);
    $this->getJson('/api/v1/public/events')->assertOk(); // warm-up: the first request also writes cache rows
    $one = queriesOf(fn () => $this->getJson('/api/v1/public/events')->assertOk()->assertJsonPath('data.0.seats_left', 6));

    foreach (range(2, 7) as $i) {
        makeEvent(['slug' => "e{$i}", 'capacity' => 10], ['quantity' => 10]);
    }

    $many = queriesOf(fn () => $this->getJson('/api/v1/public/events')->assertOk()->assertJsonCount(7, 'data')->assertJsonMissingPath('data.3.sessions')->assertJsonMissingPath('data.3.description'));

    expect($many)->toBe($one);
});

it('shows an event with the same number of queries however many ticket types it has', function () {
    $event = makeEvent(['slug' => 'big', 'capacity' => 50], ['quantity' => 10]);
    $this->getJson('/api/v1/public/events/big')->assertOk();
    $one = queriesOf(fn () => $this->getJson('/api/v1/public/events/big')->assertOk()->assertJsonCount(1, 'data.ticket_types'));

    foreach (range(1, 5) as $i) {
        $event->ticketTypes()->create(['name' => "T{$i}", 'price' => 0, 'quantity' => 10]);
    }

    $many = queriesOf(fn () => $this->getJson('/api/v1/public/events/big')->assertOk()->assertJsonCount(6, 'data.ticket_types'));

    expect($many)->toBe($one);
});
