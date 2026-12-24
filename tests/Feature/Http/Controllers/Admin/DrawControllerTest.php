<?php

use App\Models\Entry;
use App\Models\User;
use App\Models\Winner;

it('rehearses with sample names while entries are open', function () {
    $this->travelTo('2026-12-24 23:59:59');
    Entry::factory()->create(['name' => 'Nimal Perera']);

    $this->actingAs(User::factory()->create())
        ->postJson('/admin/draw')
        ->assertOk()
        ->assertJsonCount(10, 'winners')
        ->assertJsonPath('winners.0.bill_number', 'SAMPLE-1')
        ->assertDontSee('Nimal Perera');

    $this->assertDatabaseEmpty(Winner::class);
});

it('draws the winners with masked numbers and bill numbers once entries close', function () {
    $this->travelTo('2026-12-25 08:00:00');
    $entry = Entry::factory()->create(['name' => 'Nimal Perera', 'whatsapp' => '94771234567', 'bill_number' => 'SW-1042', 'created_at' => '2026-12-10 19:00:00']);

    $this->actingAs(User::factory()->create())
        ->postJson('/admin/draw')
        ->assertOk()
        ->assertExactJson(['winners' => [['place' => 1, 'name' => 'Nimal Perera', 'whatsapp' => '+9477 ••• ••67', 'bill_number' => 'SW-1042']]]);

    expect(Winner::sole()->entry_id)->toBe($entry->id);
});

it('returns the same winners when the draw screen is opened again', function () {
    $this->travelTo('2026-12-25 08:00:00');
    Entry::factory(30)->create(['created_at' => '2026-12-10 19:00:00']);
    $this->actingAs(User::factory()->create());

    $firstDraw = $this->postJson('/admin/draw')->json('winners');
    $secondDraw = $this->postJson('/admin/draw')->json('winners');

    expect($secondDraw)->toBe($firstDraw)->toHaveCount(10);
});

it('labels the draw screen as a rehearsal only while entries are open', function () {
    $this->actingAs(User::factory()->create());

    $this->travelTo('2026-12-20 10:00:00');
    $this->get('/admin/draw')->assertOk()->assertSee('Rehearsal');

    $this->travelTo('2026-12-25 08:00:00');
    $this->get('/admin/draw')->assertOk()->assertDontSee('Rehearsal');
});
