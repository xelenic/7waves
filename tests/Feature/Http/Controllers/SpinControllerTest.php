<?php

use App\Models\Entry;
use App\Models\Spin;

beforeEach(function () {
    $this->travelTo('2026-12-10 19:00:00');
    config(['kiosk.wheel.slices' => [['label' => 'Free dessert', 'wins' => true, 'chance' => 1, 'stock' => null]]]);
});

it('lists the Christmas draw prizes while the draw is open', function () {
    config(['kiosk.prizes' => [1 => 'Royal Family Dinner for 4 Persons', 2 => '15% Discount on Next Bill', 3 => '15% Discount on Next Bill']]);

    $this->get('/wheel')
        ->assertOk()
        ->assertSeeInOrder(['Spin &amp; Win', 'Our Christmas draw prizes', 'Royal Family Dinner for 4 Persons', '2 × 15% Discount on Next Bill', 'Every spin enters your bill in the draw.', 'Tap to spin'], false)
        ->assertDontSee('Free dessert</li>', false);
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
        ->assertSeeInOrder(['Spin &amp; Win', 'Free dessert', 'Not every spin wins.', 'Tap to spin'], false)
        ->assertDontSee('Dinner for 2')
        ->assertDontSee('So close!</li>', false);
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
