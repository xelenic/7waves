<?php

use App\Models\Entry;
use App\Models\Spin;
use App\Models\User;

it('lists spins with a ready-to-send WhatsApp message for prizes', function () {
    Spin::factory()
        ->for(Entry::factory()->state(['name' => 'Nimal', 'whatsapp' => '94771234567', 'bill_number' => 'SW-1042']))
        ->create();
    Spin::factory()->withoutPrize()->create();

    $this->actingAs(User::factory()->create())
        ->get('/admin/spins')
        ->assertOk()
        ->assertSee('2 spins, 1 prize won, 0 handed over')
        ->assertSee('No prize')
        ->assertSee('https://wa.me/94771234567?text=Hi%20Nimal', false)
        ->assertSee(rawurlencode('prize wheel: Free dessert.'), false);
});

it('finds a guest by the number they give', function () {
    Spin::factory()->for(Entry::factory()->state(['name' => 'Nimal Perera', 'whatsapp' => '94771234567']))->create();
    Spin::factory()->for(Entry::factory()->state(['name' => 'Someone Else', 'whatsapp' => '94700000000']))->create();

    $this->actingAs(User::factory()->create())
        ->get('/admin/spins?search=077 123 4567')
        ->assertOk()
        ->assertSee('Nimal Perera')
        ->assertDontSee('Someone Else');
});

it('marks a prize as handed over and back', function () {
    $this->freezeSecond();
    $spin = Spin::factory()->create();
    $this->actingAs(User::factory()->create());

    $this->patch("/admin/spins/{$spin->id}", ['claimed' => 1])->assertRedirect();
    expect($spin->refresh()->claimed_at)->toEqual(now());

    $this->patch("/admin/spins/{$spin->id}", ['claimed' => 0])->assertRedirect();
    expect($spin->refresh()->claimed_at)->toBeNull();
});

it('returns 404 when handing over a spin without a prize', function () {
    $spin = Spin::factory()->withoutPrize()->create();

    $this->actingAs(User::factory()->create())->patch("/admin/spins/{$spin->id}", ['claimed' => 1])->assertNotFound();
});

it('sends visitors who are not signed in to the login page', function () {
    $this->get('/admin/spins')->assertRedirect('/login');
});
