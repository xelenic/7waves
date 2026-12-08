<?php

use App\Models\Entry;
use App\Models\Spin;
use App\Support\QrCode;

beforeEach(function () {
    $this->travelTo('2026-12-10 19:00:00');
    config(['kiosk.wheel.slices' => [['label' => 'Free dessert', 'wins' => true, 'chance' => 1, 'stock' => null]]]);
});

it('lists the Christmas draw prizes by place while the draw is open', function () {
    config(['kiosk.prizes' => [1 => 'Royal Family Dinner for 4 Persons', 2 => 'Special Dinner for 2 Persons', 3 => '15% Discount on Next Bill', 4 => '15% Discount on Next Bill', 5 => '15% Discount on Next Bill']]);

    $this->get('/wheel')
        ->assertOk()
        ->assertSeeInOrder(['Spin &amp; Win', 'Our Christmas draw prizes', '>1st place<', 'Royal Family Dinner for 4 Persons', '>2nd place<', 'Special Dinner for 2 Persons', '>3rd to 5th place<', '15% Discount on Next Bill', 'Every spin enters your bill in the draw.', 'Tap to spin'], false)
        ->assertDontSee('>Free dessert<', false);
});

it('lists only the wheel prizes guests can still win once the draw has closed', function () {
    $this->travelTo('2026-12-26 19:00:00');
    config(['kiosk.wheel.slices' => [
        ['label' => 'Free dessert', 'wins' => true, 'chance' => 1, 'stock' => null],
        ['label' => 'Dinner for 2', 'wins' => true, 'chance' => 1, 'stock' => 0],
        ['label' => 'So close!', 'wins' => false, 'chance' => 1, 'stock' => null],
    ]]);

    $this->get('/wheel')
        ->assertOk()
        ->assertSeeInOrder(['Spin &amp; Win', '>Free dessert<', 'Not every spin wins.', 'Tap to spin'], false)
        ->assertDontSee('Dinner for 2')
        ->assertDontSee('1st place')
        ->assertDontSee('>So close!<', false);
});

it('tells guests how to claim a draw prize only while the draw is open', function () {
    config([
        'kiosk.review_url' => 'https://example.com/review',
        'kiosk.social_urls' => ['Instagram' => 'https://example.com/instagram', 'TikTok' => 'https://example.com/tiktok', 'Facebook' => 'https://example.com/facebook'],
    ]);

    $this->get('/wheel')
        ->assertOk()
        ->assertSeeInOrder(['You are in our Christmas draw!', 'you must like or follow at least one of our pages', QrCode::svg('https://example.com/instagram'), 'Instagram', QrCode::svg('https://example.com/tiktok'), 'TikTok', QrCode::svg('https://example.com/facebook'), 'Facebook', QrCode::svg('https://example.com/review'), 'Reviews are optional and do not affect the draw.'], false)
        ->assertDontSee('Link not set');

    $this->travelTo('2026-12-26 19:00:00');

    $this->get('/wheel')->assertOk()->assertDontSee('You are in our Christmas draw!')->assertDontSee('data-go="follow"', false);
});

it('shows that the wheel is closed', function () {
    config(['kiosk.wheel.is_open' => false]);

    $this->get('/wheel')->assertOk()->assertSee('The prize wheel is closed right now.')->assertDontSee('Tap to spin');
});

it('gives a new guest a spin and enters their bill in the draw', function () {
    $this->postJson('/spins', ['name' => 'Nimal', 'whatsapp' => '077 123 4567', 'bill_number' => '#sw-1042'])
        ->assertCreated()
        ->assertExactJson(['slices' => [['label' => 'Free dessert', 'wins' => true]], 'landed' => 0, 'bill_number' => 'SW-1042']);

    expect(Entry::sole()->only(['name', 'whatsapp', 'bill_number']))
        ->toBe(['name' => 'Nimal', 'whatsapp' => '94771234567', 'bill_number' => 'SW-1042'])
        ->and(Entry::sole()->spin->prize)->toBe('Free dessert');
});

it('lets a guest from the Christmas kiosk spin with the same bill', function () {
    $entry = Entry::factory()->create(['whatsapp' => '94771234567', 'bill_number' => 'SW-1042']);

    $this->postJson('/spins', ['name' => 'Nimal', 'whatsapp' => '0771234567', 'bill_number' => 'SW-1042'])->assertCreated();

    expect(Spin::sole()->entry_id)->toBe($entry->id);
    $this->assertDatabaseCount(Entry::class, 1);
});

it('rejects a bill that cannot spin', function (Closure $arrange) {
    $arrange();

    $this->postJson('/spins', ['name' => 'Nimal', 'whatsapp' => '0771234567', 'bill_number' => 'SW-1042'])
        ->assertUnprocessable()
        ->assertOnlyJsonValidationErrors(['bill_number' => 'This bill has already been used.']);
})->with([
    'already spun' => [fn () => Spin::factory()->for(Entry::factory()->state(['whatsapp' => '94771234567', 'bill_number' => 'SW-1042']))->create()],
    'entered by someone else' => [fn () => Entry::factory()->create(['whatsapp' => '94700000000', 'bill_number' => 'SW-1042'])],
]);

it('returns 403 when the wheel is closed', function () {
    config(['kiosk.wheel.is_open' => false]);

    $this->postJson('/spins', ['name' => 'Nimal', 'whatsapp' => '0771234567', 'bill_number' => '1042'])
        ->assertForbidden()
        ->assertJson(['message' => 'The prize wheel is closed.']);
});
