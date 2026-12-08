<?php

use App\Models\Entry;
use App\Models\Spin;

it('enters a guest into the draw', function () {
    $this->travelTo('2026-12-10 19:00:00');

    $response = $this->postJson('/entries', ['name' => '  Nimal   Perera ', 'whatsapp' => '077 123 4567', 'bill_number' => '#sw-1042 ']);

    $entry = Entry::sole();
    $response->assertCreated()->assertExactJson(['photo_upload_url' => "/entries/{$entry->token}/photo"]);
    expect($entry->only(['name', 'whatsapp', 'bill_number']))
        ->toBe(['name' => 'Nimal Perera', 'whatsapp' => '94771234567', 'bill_number' => 'SW-1042']);
});

it('asks for every detail when the form is empty', function () {
    $this->travelTo('2026-12-10 19:00:00');

    $this->postJson('/entries')->assertUnprocessable()->assertJsonValidationErrors([
        'name' => 'Enter your name.',
        'whatsapp' => 'Enter your WhatsApp number.',
        'bill_number' => 'Enter the number printed on your bill.',
    ]);
});

it('rejects details that cannot be right', function (string $field, string $value, string $message) {
    $this->travelTo('2026-12-10 19:00:00');

    $this->postJson('/entries', ['name' => 'Nimal', 'whatsapp' => '0771234567', 'bill_number' => '1042', $field => $value])
        ->assertUnprocessable()
        ->assertOnlyJsonValidationErrors([$field => $message]);
})->with([
    'one letter name' => ['name', 'N', 'Enter your name.'],
    'incomplete number' => ['whatsapp', '07712', 'Check the number, for example 077 123 4567.'],
    'bill with symbols' => ['bill_number', '10*42', 'Check the number printed on your bill.'],
]);

it('accepts each bill only once', function () {
    $this->travelTo('2026-12-10 19:00:00');
    Entry::factory()->create(['bill_number' => 'SW-1042']);

    $this->postJson('/entries', ['name' => 'Nimal', 'whatsapp' => '0771234567', 'bill_number' => 'sw-1042'])
        ->assertUnprocessable()
        ->assertOnlyJsonValidationErrors(['bill_number' => 'This bill is already in the draw.']);
});

it('lets a guest from the prize wheel carry on to the photo without a second entry', function () {
    $this->travelTo('2026-12-10 19:00:00');
    $spin = Spin::factory()->for(Entry::factory()->state(['whatsapp' => '94771234567', 'bill_number' => 'SW-1042']))->create();

    $this->postJson('/entries', ['name' => 'Nimal', 'whatsapp' => '0771234567', 'bill_number' => 'SW-1042'])
        ->assertCreated()
        ->assertExactJson(['photo_upload_url' => "/entries/{$spin->entry->token}/photo"]);

    $this->assertDatabaseCount(Entry::class, 1);
});

it('returns 403 outside the campaign dates', function (string $date) {
    $this->travelTo($date);

    $this->postJson('/entries', ['name' => 'Nimal', 'whatsapp' => '0771234567', 'bill_number' => '1042'])
        ->assertForbidden();

    $this->assertDatabaseEmpty(Entry::class);
})->with(['before it opens' => '2026-11-30 23:59:59', 'after it closes' => '2026-12-25 00:00:00']);
