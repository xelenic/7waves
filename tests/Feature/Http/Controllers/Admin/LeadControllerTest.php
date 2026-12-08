<?php

use App\Models\Entry;
use App\Models\Spin;
use App\Models\User;
use App\Models\Winner;
use Illuminate\Support\Facades\Storage;

it('finds entries by name, number or bill', function (string $search) {
    Entry::factory()->create(['name' => 'Nimal Perera', 'whatsapp' => '94771234567', 'bill_number' => 'SW-1042']);
    Entry::factory()->create(['name' => 'Someone Else', 'whatsapp' => '94700000000', 'bill_number' => 'SW-9999']);

    $this->actingAs(User::factory()->create())
        ->get('/admin/leads?search='.$search)
        ->assertOk()
        ->assertSee('Nimal Perera')
        ->assertDontSee('Someone Else');
})->with(['name' => 'nimal', 'part of the number' => '1234567', 'number as guests write it' => '077 123 4567', 'bill' => '1042']);

it('shows leads from the chosen dates, including both days', function () {
    Entry::factory()->create(['name' => 'Day Before', 'created_at' => '2026-12-09 23:59:59']);
    Entry::factory()->create(['name' => 'First Day', 'created_at' => '2026-12-10 00:00:00']);
    Entry::factory()->create(['name' => 'Last Day', 'created_at' => '2026-12-11 23:59:59']);
    Entry::factory()->create(['name' => 'Day After', 'created_at' => '2026-12-12 00:00:00']);

    $this->actingAs(User::factory()->create())
        ->get('/admin/leads?from=2026-12-10&to=2026-12-11')
        ->assertOk()
        ->assertSeeInOrder(['2 guests', 'Last Day', 'First Day'])
        ->assertDontSee('Day Before')
        ->assertDontSee('Day After');
});

it('rejects a filter date that is not a date', function () {
    $this->actingAs(User::factory()->create())
        ->get('/admin/leads?from=yesterday')
        ->assertSessionHasErrors('from');
});

it('escapes guest names', function () {
    Entry::factory()->create(['name' => '<script>alert(1)</script>']);

    $this->actingAs(User::factory()->create())
        ->get('/admin/leads')
        ->assertDontSee('<script>alert(1)</script>', false);
});

it('deletes an entry together with its photo', function () {
    Storage::fake();
    $entry = Entry::factory()->withPhoto()->create();

    $this->actingAs(User::factory()->create())->delete("/admin/leads/{$entry->id}")->assertSessionHas('status');

    $this->assertModelMissing($entry);
    Storage::assertMissing($entry->photo_path);
});

it('deletes the wheel spin together with its entry', function () {
    $spin = Spin::factory()->create();

    $this->actingAs(User::factory()->create())->delete("/admin/leads/{$spin->entry_id}")->assertSessionHas('status');

    $this->assertModelMissing($spin);
});

it('does not delete an entry that was drawn', function () {
    $winner = Winner::factory()->create();

    $this->actingAs(User::factory()->create())->delete("/admin/leads/{$winner->entry_id}")->assertSessionHas('error');

    $this->assertModelExists($winner->entry);
});
