<?php

use App\Actions\DrawWinners;
use App\Models\Entry;
use App\Models\Winner;

it('picks a different guest for each of the 10 places', function () {
    $this->travelTo('2026-12-10 19:00:00');
    Entry::factory(30)->create();

    app(DrawWinners::class)->handle();

    expect(Winner::orderBy('place')->pluck('place')->all())->toBe([1, 2, 3, 4, 5, 6, 7, 8, 9, 10])
        ->and(Winner::distinct()->count('entry_id'))->toBe(10);
});

it('never gives two places to the same WhatsApp number', function () {
    $this->travelTo('2026-12-10 19:00:00');
    Entry::factory(20)->create(['whatsapp' => '94771234567']);
    Entry::factory()->create(['whatsapp' => '94770000000']);

    app(DrawWinners::class)->handle();

    expect(Winner::with('entry')->get()->pluck('entry.whatsapp')->sort()->values()->all())
        ->toBe(['94770000000', '94771234567']);
});

it('ignores entries made outside the campaign', function () {
    Entry::factory()->create(['created_at' => '2026-11-30 23:59:59']);
    Entry::factory()->create(['created_at' => '2026-12-25 00:00:00']);
    $firstEligible = Entry::factory()->create(['created_at' => '2026-12-01 00:00:00']);
    $lastEligible = Entry::factory()->create(['created_at' => '2026-12-24 23:59:59']);

    app(DrawWinners::class)->handle();

    expect(Winner::orderBy('entry_id')->pluck('entry_id')->all())->toBe([$firstEligible->id, $lastEligible->id]);
});

it('keeps standing winners and only fills vacant places', function () {
    $this->travelTo('2026-12-10 19:00:00');
    $standingWinner = Winner::factory()->create(['place' => 1]);
    $disqualifiedWinner = Winner::factory()->disqualified()->create(['place' => 2]);
    Entry::factory()->create(['whatsapp' => $disqualifiedWinner->entry->whatsapp]);
    $backup = Entry::factory()->create();

    app(DrawWinners::class)->handle();

    expect(Winner::standing()->orderBy('place')->pluck('entry_id', 'place')->all())
        ->toBe([1 => $standingWinner->entry_id, 2 => $backup->id]);
});

it('draws every place again on a redraw', function () {
    $this->travelTo('2026-12-10 19:00:00');
    Entry::factory(30)->create();
    app(DrawWinners::class)->handle();
    $firstDraw = Winner::pluck('id');

    expect(app(DrawWinners::class)->redraw())->toBeTrue()
        ->and(Winner::orderBy('place')->pluck('place')->all())->toBe([1, 2, 3, 4, 5, 6, 7, 8, 9, 10])
        ->and(Winner::whereIn('id', $firstDraw)->exists())->toBeFalse();
});

it('refuses to redraw once staff have started on a winner', function (string $column) {
    $this->travelTo('2026-12-10 19:00:00');
    Entry::factory(5)->create();
    $handledWinner = Winner::factory()->create(['place' => 1, $column => now()]);

    expect(app(DrawWinners::class)->redraw())->toBeFalse()
        ->and(Winner::pluck('id')->all())->toBe([$handledWinner->id]);
})->with(['notified_at', 'bill_verified_at', 'follow_verified_at', 'disqualified_at']);
