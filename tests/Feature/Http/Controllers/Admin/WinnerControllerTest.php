<?php

use App\Models\Entry;
use App\Models\User;
use App\Models\Winner;

it('shows each winner with a ready-to-send WhatsApp message', function () {
    Winner::factory()
        ->for(Entry::factory()->state(['name' => 'Nimal', 'whatsapp' => '94771234567', 'bill_number' => 'SW-1042']))
        ->create(['place' => 2]);

    $this->actingAs(User::factory()->create())
        ->get('/admin/winners')
        ->assertOk()
        ->assertSee('https://wa.me/94771234567?text=Merry%20Christmas%20Nimal', false)
        ->assertSee(rawurlencode('2nd place in the Seven Waves Christmas draw: Special Dinner for 2 Persons.'), false)
        ->assertSee(rawurlencode('you like or follow at least two of our pages'), false);
});

it('marks a winner ready to claim after the bill and follow checks', function () {
    $winner = Winner::factory()->create();
    $this->actingAs(User::factory()->create());

    $this->patch("/admin/winners/{$winner->id}", ['item' => 'bill_verified_at', 'done' => 1])->assertRedirect();
    expect($winner->refresh()->canClaim())->toBeFalse();

    $this->patch("/admin/winners/{$winner->id}", ['item' => 'follow_verified_at', 'done' => 1])->assertRedirect();
    expect($winner->refresh()->canClaim())->toBeTrue();

    $this->patch("/admin/winners/{$winner->id}", ['item' => 'bill_verified_at', 'done' => 0])->assertRedirect();
    expect($winner->refresh()->canClaim())->toBeFalse();
});

it('rejects changes to anything outside the checklist', function () {
    $winner = Winner::factory()->create(['place' => 5]);

    $this->actingAs(User::factory()->create())
        ->patch("/admin/winners/{$winner->id}", ['item' => 'place', 'done' => 1])
        ->assertSessionHasErrors('item');

    expect($winner->refresh()->place)->toBe(5);
});
