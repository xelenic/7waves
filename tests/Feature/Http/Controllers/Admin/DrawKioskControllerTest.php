<?php

use App\Models\User;
use App\Models\Winner;

it('keeps the kiosk draw screen for signed-in staff', function () {
    $this->get('/admin/draw/kiosk')->assertRedirect('/login');
});

it('shows every prize by place before the draw', function () {
    $this->travelTo('2026-12-25 08:00:00');
    config(['kiosk.prizes' => [1 => 'Royal Family Dinner for 4 Persons', 2 => 'Special Dinner for 2 Persons', 3 => '15% Discount on Next Bill', 4 => '15% Discount on Next Bill']]);

    $this->actingAs(User::factory()->create())
        ->get('/admin/draw/kiosk')
        ->assertOk()
        ->assertSeeInOrder(['Christmas Draw', '4 winners. Who will it be?', '>1st place<', 'Royal Family Dinner for 4 Persons', '>2nd place<', 'Special Dinner for 2 Persons', '>3rd to 4th place<', '15% Discount on Next Bill', 'Start the draw'], false)
        ->assertDontSee('Rehearsal')
        ->assertDontSee('Show all winners');
});

it('labels the kiosk draw as a rehearsal while entries are open', function () {
    $this->travelTo('2026-12-20 10:00:00');

    $this->actingAs(User::factory()->create())
        ->get('/admin/draw/kiosk')
        ->assertOk()
        ->assertSee('Rehearsal with sample names. Nothing is saved.');
});

it('offers a new draw that replaces the current winners', function () {
    $this->travelTo('2026-12-25 08:00:00');
    Winner::factory()->create(['place' => 1]);

    $this->actingAs(User::factory()->create())
        ->get('/admin/draw/kiosk')
        ->assertOk()
        ->assertSeeInOrder(['A new draw replaces the current winners.', 'Start a new draw', 'Show current winners']);
});

it('only reveals the winners once staff have started contacting them', function () {
    $this->travelTo('2026-12-25 08:00:00');
    Winner::factory()->create(['place' => 1, 'bill_verified_at' => now()]);

    $this->actingAs(User::factory()->create())
        ->get('/admin/draw/kiosk')
        ->assertOk()
        ->assertSeeInOrder(['Staff have started contacting these winners, so the draw is locked.', 'Reveal the winners', 'Show all winners'])
        ->assertDontSee('Start a new draw');
});
