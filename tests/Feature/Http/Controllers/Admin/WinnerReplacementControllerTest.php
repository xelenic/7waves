<?php

use App\Models\Entry;
use App\Models\User;
use App\Models\Winner;

beforeEach(fn () => $this->travelTo('2026-12-25 09:00:00'));

it('disqualifies a winner and draws a backup for the same place', function () {
    $winner = Winner::factory()->create(['place' => 3]);
    $backup = Entry::factory()->create(['created_at' => '2026-12-10 19:00:00']);
    Winner::factory()->count(2)->sequence(['place' => 1], ['place' => 2])->create();

    $this->actingAs(User::factory()->create())
        ->post("/admin/winners/{$winner->id}/replacement")
        ->assertSessionHas('status', "{$backup->name} replaces {$winner->entry->name}.");

    expect($winner->refresh()->disqualified_at)->not->toBeNull()
        ->and(Winner::standing()->firstWhere('place', 3)->entry_id)->toBe($backup->id);
});

it('says so when no backup is left', function () {
    $winner = Winner::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post("/admin/winners/{$winner->id}/replacement")
        ->assertSessionHas('error');

    expect(Winner::standing()->exists())->toBeFalse();
});

it('does not replace the same winner twice', function () {
    $winner = Winner::factory()->disqualified()->create();
    Entry::factory()->create(['created_at' => '2026-12-10 19:00:00']);

    $this->actingAs(User::factory()->create())
        ->post("/admin/winners/{$winner->id}/replacement")
        ->assertSessionHas('error');

    $this->assertDatabaseCount(Winner::class, 1);
});
