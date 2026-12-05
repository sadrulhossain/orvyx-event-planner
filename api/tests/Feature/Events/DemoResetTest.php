<?php

use App\Models\Event;

it('refuses to wipe the database in production', function () {
    makeEvent(['slug' => 'keep-me']);
    app()->detectEnvironment(fn () => 'production');

    $this->artisan('demo:reset', ['--force' => true])
        ->expectsOutputToContain('disabled when APP_ENV=production')
        ->assertFailed();

    expect(Event::query()->where('slug', 'keep-me')->exists())->toBeTrue();
});
