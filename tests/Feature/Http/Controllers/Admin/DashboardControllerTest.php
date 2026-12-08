<?php

use App\Models\Entry;
use App\Models\User;

it('counts leads, entries and entries per day', function () {
    $this->travelTo('2026-12-03 12:00:00');
    Entry::factory()->create(['whatsapp' => '94771234567', 'created_at' => '2026-12-01 19:00:00']);
    Entry::factory()->create(['whatsapp' => '94771234567', 'created_at' => '2026-12-03 09:00:00']);
    Entry::factory()->create(['created_at' => '2026-12-03 10:00:00']);

    $response = $this->actingAs(User::factory()->create())->get('/admin');

    $response->assertOk()->assertViewHasAll(['totalGuests' => 2, 'totalEntries' => 3, 'entriesToday' => 2]);
    expect($response->viewData('dailyEntries')->pluck('count')->all())->toBe([1, 0, 2]);
});

it('loads on every side of the campaign', function (string $date, string $status) {
    $this->travelTo($date);

    $this->actingAs(User::factory()->create())->get('/admin')->assertOk()->assertSee($status);
})->with([
    'before it opens' => ['2026-11-20 12:00:00', 'Entries open on 1 December'],
    'while it is open' => ['2026-12-10 12:00:00', 'Entries are open until 25 December'],
    'after it closes' => ['2026-12-25 08:00:00', 'Entries are closed'],
]);

it('warns about kiosk links that are not set', function () {
    config(['kiosk.review_url' => null, 'kiosk.social_urls' => ['Instagram' => 'https://example.com', 'TikTok' => null, 'Facebook' => null]]);

    $this->actingAs(User::factory()->create())
        ->get('/admin')
        ->assertSee('no QR code for Google review, TikTok and Facebook');
});
