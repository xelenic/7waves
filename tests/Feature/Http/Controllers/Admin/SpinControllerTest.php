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

it('sends visitors who are not signed in to the login page', function () {
    $this->get('/admin/spins')->assertRedirect('/login');
});

it('shows the edit form with the spin and guest details', function () {
    $spin = Spin::factory()
        ->for(Entry::factory()->state(['name' => 'Nimal', 'whatsapp' => '94771234567', 'bill_number' => 'SW-1042']))
        ->create(['prize' => 'Free dessert']);

    $this->actingAs(User::factory()->create())
        ->get("/admin/spins/{$spin->id}/edit")
        ->assertOk()
        ->assertSee('Edit spin')
        ->assertSee('value="Nimal"', false)
        ->assertSee('value="+94771234567"', false)
        ->assertSee('value="SW-1042"', false)
        ->assertSee('<option value="Free dessert" selected>', false)
        ->assertSee('Free mocktail');
});

it('saves the prize, hand-over and guest details', function () {
    $this->freezeSecond();
    $spin = Spin::factory()->create(['prize' => 'Free dessert']);

    $this->actingAs(User::factory()->create())
        ->put("/admin/spins/{$spin->id}", [
            'prize' => 'Free mocktail',
            'handed_over' => '1',
            'handed_over_at' => '',
            'name' => '  Nimal   Perera ',
            'whatsapp' => '077 123 4567',
            'bill_number' => '#sw 1043',
        ])
        ->assertRedirect('/admin/spins')
        ->assertSessionHas('status', 'Saved the spin for Nimal Perera.');

    $spin->refresh();
    expect($spin->prize)->toBe('Free mocktail')
        ->and($spin->claimed_at)->toEqual(now())
        ->and($spin->entry->only('name', 'whatsapp', 'bill_number'))->toBe([
            'name' => 'Nimal Perera',
            'whatsapp' => '94771234567',
            'bill_number' => 'SW1043',
        ]);
});

it('records the hand-over time staff enter', function () {
    $spin = Spin::factory()->create();

    $this->actingAs(User::factory()->create())
        ->put("/admin/spins/{$spin->id}", [...spinFormFields($spin), 'handed_over' => '1', 'handed_over_at' => '2026-12-01T18:30'])
        ->assertRedirect('/admin/spins');

    expect($spin->refresh()->claimed_at->format('Y-m-d H:i'))->toBe('2026-12-01 18:30');
});

it('clears the hand-over when it is unticked', function () {
    $spin = Spin::factory()->create(['claimed_at' => now()]);

    $this->actingAs(User::factory()->create())
        ->put("/admin/spins/{$spin->id}", [...spinFormFields($spin), 'handed_over' => '0'])
        ->assertRedirect('/admin/spins');

    expect($spin->refresh()->claimed_at)->toBeNull();
});

it('rejects invalid changes without saving anything', function (array $changes, string $field) {
    Entry::factory()->create(['bill_number' => 'TAKEN-1']);
    $spin = Spin::factory()->create(['prize' => 'Free dessert']);

    $this->actingAs(User::factory()->create())
        ->from("/admin/spins/{$spin->id}/edit")
        ->put("/admin/spins/{$spin->id}", [...spinFormFields($spin), ...$changes])
        ->assertRedirect("/admin/spins/{$spin->id}/edit")
        ->assertSessionHasErrors($field);

    expect($spin->refresh()->prize)->toBe('Free dessert');
})->with([
    'a prize not on the wheel' => [['prize' => 'A free car'], 'prize'],
    'a slice without a prize' => [['prize' => 'So close!'], 'prize'],
    'a hand-over without a prize' => [['prize' => '', 'handed_over' => '1'], 'handed_over'],
    'a hand-over in the future' => [['handed_over' => '1', 'handed_over_at' => '2999-01-01T10:00'], 'handed_over_at'],
    'an empty name' => [['name' => ' '], 'name'],
    'an invalid WhatsApp number' => [['whatsapp' => '12'], 'whatsapp'],
    'a bill used by another entry' => [['bill_number' => 'taken-1'], 'bill_number'],
]);

it('keeps a prize that has since been removed from the wheel', function () {
    $spin = Spin::factory()->create(['prize' => 'Old prize']);

    $this->actingAs(User::factory()->create())
        ->put("/admin/spins/{$spin->id}", spinFormFields($spin))
        ->assertRedirect('/admin/spins')
        ->assertSessionHasNoErrors();

    expect($spin->refresh()->prize)->toBe('Old prize');
});

it('deletes a spin but keeps the lead so the guest can spin again', function () {
    $spin = Spin::factory()->create();

    $this->actingAs(User::factory()->create())
        ->delete("/admin/spins/{$spin->id}")
        ->assertRedirect('/admin/spins')
        ->assertSessionHas('status');

    expect(Spin::find($spin->id))->toBeNull()
        ->and($spin->entry->fresh())->not->toBeNull();
});

it('does not let visitors who are not signed in edit or delete spins', function () {
    $spin = Spin::factory()->create();

    $this->get("/admin/spins/{$spin->id}/edit")->assertRedirect('/login');
    $this->put("/admin/spins/{$spin->id}", spinFormFields($spin))->assertRedirect('/login');
    $this->delete("/admin/spins/{$spin->id}")->assertRedirect('/login');

    expect(Spin::find($spin->id))->not->toBeNull();
});

/**
 * The edit form as it is first shown, with nothing changed.
 *
 * @return array<string, string>
 */
function spinFormFields(Spin $spin): array
{
    return [
        'prize' => (string) $spin->prize,
        'handed_over' => $spin->claimed_at ? '1' : '0',
        'handed_over_at' => (string) $spin->claimed_at?->format('Y-m-d\TH:i'),
        'name' => $spin->entry->name,
        'whatsapp' => '+'.$spin->entry->whatsapp,
        'bill_number' => $spin->entry->bill_number,
    ];
}
