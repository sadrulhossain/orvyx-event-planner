<?php

use App\Models\Service;

beforeEach(function () {
    config(['locales.supported' => ['en', 'bn'], 'locales.default' => 'en', 'locales.second' => 'bn']);
    Service::create(['title' => 'Q', 'title_2nd' => 'প্র', 'description' => 'A']); // description_2nd empty
});

it('keeps both languages without ?lang', function () {
    $this->getJson('/api/v1/public/services')
        ->assertOk()
        ->assertJsonPath('data.0.title', 'Q')
        ->assertJsonPath('data.0.title_2nd', 'প্র');
});

it('returns the second language under the base keys for ?lang=<second>', function () {
    $response = $this->getJson('/api/v1/public/services?lang=bn')->assertOk();

    $response->assertJsonPath('data.0.title', 'প্র')
        ->assertJsonPath('data.0.description', 'A'); // empty twin falls back to the first language
    expect($response->json('data.0'))->not->toHaveKeys(['title_2nd', 'description_2nd']);
});

it('returns the first language only for ?lang=<default>', function () {
    $response = $this->getJson('/api/v1/public/services?lang=en')->assertOk();

    $response->assertJsonPath('data.0.title', 'Q');
    expect($response->json('data.0'))->not->toHaveKeys(['title_2nd', 'description_2nd']);
});

it('rejects unsupported languages', function () {
    $response = $this->getJson('/api/v1/public/services?lang=xx')->assertStatus(422);

    expect(array_keys($response->json('error.details')))->toEqual(['lang']);
});

it('shows one visible service publicly, falls back per field, and hides the others with 404', function () {
    $shown = Service::create(['title' => 'Cut', 'title_2nd' => 'কাট', 'description' => 'Haircut', 'is_visible' => true]);
    $hidden = Service::create(['title' => 'Secret', 'is_visible' => false]);

    $this->getJson("/api/v1/public/services/{$shown->id}?lang=bn")
        ->assertOk()
        ->assertJsonPath('data.title', 'কাট')
        ->assertJsonPath('data.description', 'Haircut'); // empty description_2nd falls back

    $this->getJson("/api/v1/public/services/{$hidden->id}")->assertNotFound();
    $this->getJson('/api/v1/public/services/999999')->assertNotFound();
});
