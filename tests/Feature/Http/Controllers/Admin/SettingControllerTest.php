<?php

use App\Models\Setting;
use App\Models\User;
use App\Models\Winner;

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function settingsForm(array $changes = []): array
{
    return [
        'export' => ['rows' => 'guest', 'columns' => ['name', 'whatsapp']],
        'review_url' => 'https://example.com/review',
        'social_urls' => ['Instagram' => 'https://example.com/instagram', 'TikTok' => '', 'Facebook' => ''],
        'wheel' => ['is_open' => '1', 'slices' => wheelSlicesForm()],
        'opens_at' => '2026-12-01T00:00',
        'closes_at' => '2026-12-25T00:00',
        'minimum_bill' => 4000,
        'prizes' => array_fill(1, 10, 'Dinner'),
        ...$changes,
    ];
}

/**
 * @param  array<string, mixed>  $firstSlice
 * @return array<int, array<string, mixed>>
 */
function wheelSlicesForm(array $firstSlice = []): array
{
    $emptySlice = ['label' => '', 'wins' => '1', 'chance' => '', 'stock' => ''];

    return [
        1 => ['label' => 'Free kottu', 'wins' => '1', 'chance' => '3', 'stock' => '5', ...$firstSlice],
        2 => ['label' => 'So close!', 'wins' => '0', 'chance' => '1', 'stock' => ''],
    ] + array_fill(1, 8, $emptySlice);
}

it('applies saved settings to the kiosk', function () {
    $this->travelTo('2026-12-10 19:00:00');

    $this->actingAs(User::factory()->create())
        ->put('/admin/settings', settingsForm(['minimum_bill' => 5000, 'prizes' => [1 => 'Beach Holiday'] + array_fill(1, 10, 'Dinner')]))
        ->assertRedirect('/admin/settings')
        ->assertSessionHasNoErrors();

    $this->get('/')->assertOk()->assertSee('Spend LKR 5,000 or more and win a Beach Holiday');
});

it('puts the saved prizes on the wheel', function () {
    $this->actingAs(User::factory()->create())
        ->put('/admin/settings', settingsForm())
        ->assertSessionHasNoErrors();

    $this->get('/wheel')->assertOk()->assertViewHas('slices', fn ($slices): bool => $slices->all() === [
        ['label' => 'Free kottu', 'wins' => true],
        ['label' => 'So close!', 'wins' => false],
    ]);
    $this->get('/admin/settings')->assertOk()->assertSee('75%, 0 won');
});

it('closes the kiosk at the saved closing time', function () {
    $this->travelTo('2026-12-10 19:00:00');

    $this->actingAs(User::factory()->create())->put('/admin/settings', settingsForm(['closes_at' => '2026-12-10T18:00']));

    $this->postJson('/entries', ['name' => 'Nimal', 'whatsapp' => '0771234567', 'bill_number' => '1042'])->assertForbidden();
});

it('lets staff clear a link', function () {
    $this->actingAs(User::factory()->create())
        ->put('/admin/settings', settingsForm(['review_url' => '']))
        ->assertSessionHasNoErrors();

    $this->get('/admin')->assertSee('no QR code for Google review');
});

it('rejects settings that would break the kiosk', function (array $changes, string $field, string $message) {
    $this->actingAs(User::factory()->create())
        ->put('/admin/settings', settingsForm($changes))
        ->assertSessionHasErrors([$field => $message]);

    $this->assertDatabaseEmpty(Setting::class);
})->with([
    'no CSV columns' => [['export' => ['rows' => 'guest']], 'export.columns', 'Choose at least one column for the CSV.'],
    'script link' => [['review_url' => 'javascript:alert(1)'], 'review_url', 'Paste the full Google review link, starting with https://'],
    'incomplete page link' => [['social_urls' => ['Instagram' => 'sevenwaves', 'TikTok' => '', 'Facebook' => '']], 'social_urls.Instagram', 'Paste the full page link, starting with https://'],
    'wheel slice without a chance' => [['wheel' => ['is_open' => '1', 'slices' => wheelSlicesForm(['chance' => ''])]], 'wheel.slices.1.chance', 'Enter a whole number from 0 to 1000.'],
    'negative wheel limit' => [['wheel' => ['is_open' => '1', 'slices' => wheelSlicesForm(['stock' => '-1'])]], 'wheel.slices.1.stock', 'Enter a whole number, or leave it empty for no limit.'],
    'two wheel slices with one name' => [['wheel' => ['is_open' => '1', 'slices' => wheelSlicesForm(['label' => 'so close!'])]], 'wheel.slices.1.label', 'Give every slice a different name.'],
    'long wheel slice name' => [['wheel' => ['is_open' => '1', 'slices' => wheelSlicesForm(['label' => 'Royal family dinner for 4 persons'])]], 'wheel.slices.1.label', 'Keep this under 25 characters so it fits on the wheel.'],
    'closing before opening' => [['closes_at' => '2026-11-30T00:00'], 'closes_at', 'Entries must close after they open.'],
    'empty prize' => [['prizes' => [3 => ''] + array_fill(1, 10, 'Dinner')], 'prizes.3', 'Every place needs a prize.'],
]);

it('locks the dates and prizes once winners are drawn', function () {
    Winner::factory()->create();

    $this->actingAs(User::factory()->create())
        ->put('/admin/settings', settingsForm(['closes_at' => '2027-01-31T00:00']))
        ->assertSessionHasNoErrors();

    expect(Setting::orderBy('key')->pluck('key')->all())->toBe(['export', 'review_url', 'social_urls', 'wheel']);
});
