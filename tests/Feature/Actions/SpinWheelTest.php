<?php

use App\Actions\SpinWheel;
use App\Models\Entry;
use App\Models\Spin;

/**
 * @return array{label: string, wins: bool, chance: int, stock: int|null}
 */
function wheelSlice(string $label, bool $wins = true, int $chance = 1, ?int $stock = null): array
{
    return compact('label', 'wins', 'chance', 'stock');
}

/**
 * @return array{name: string, whatsapp: string, bill_number: string}
 */
function wheelGuest(string $billNumber = 'SW-1042'): array
{
    return ['name' => 'Nimal', 'whatsapp' => '94771234567', 'bill_number' => $billNumber];
}

it('records the prize the guest landed on', function () {
    config(['kiosk.wheel.slices' => [wheelSlice('Free dessert')]]);

    $result = app(SpinWheel::class)->handle(wheelGuest());

    expect($result['landed'])->toBe(0)
        ->and(Spin::sole()->prize)->toBe('Free dessert')
        ->and(Spin::sole()->entry->bill_number)->toBe('SW-1042');
});

it('records no prize for a slice without one', function () {
    config(['kiosk.wheel.slices' => [wheelSlice('Dinner'), wheelSlice('So close!', wins: false)]]);

    $landedSlices = collect(range(1, 40))->map(fn (int $bill): int => app(SpinWheel::class)->handle(wheelGuest("SW-{$bill}"))['landed']);

    expect($landedSlices->unique()->sort()->values()->all())->toBe([0, 1])
        ->and(Spin::orderBy('id')->pluck('prize')->all())
        ->toBe($landedSlices->map(fn (int $landed): ?string => [0 => 'Dinner', 1 => null][$landed])->all());
});

it('never gives away more than the limit of a prize', function () {
    config(['kiosk.wheel.slices' => [wheelSlice('Dinner', chance: 1000, stock: 2), wheelSlice('Free soft drink')]]);

    foreach (range(1, 12) as $bill) {
        app(SpinWheel::class)->handle(wheelGuest("SW-{$bill}"));
    }

    expect(Spin::where('prize', 'Dinner')->count())->toBe(2)
        ->and(Spin::count())->toBe(12);
});

it('takes a prize off the wheel once its limit is reached', function () {
    config(['kiosk.wheel.slices' => [wheelSlice('Dinner', stock: 1), wheelSlice('Free soft drink')]]);
    Spin::factory()->create(['prize' => 'Dinner']);

    $result = app(SpinWheel::class)->handle(wheelGuest());

    expect($result['slices']->pluck('label')->all())->toBe(['Free soft drink']);
});

it('never lands on a slice with a chance of 0', function () {
    config(['kiosk.wheel.slices' => [
        wheelSlice('Dinner', chance: 0),
        wheelSlice('You Are In Competition'),
        wheelSlice('So close!', wins: false, chance: 0),
    ]]);

    $landedSlices = collect(range(1, 30))->map(fn (int $bill): int => app(SpinWheel::class)->handle(wheelGuest("SW-{$bill}"))['landed']);

    expect($landedSlices->unique()->all())->toBe([1])
        ->and(Spin::distinct()->pluck('prize')->all())->toBe(['You Are In Competition']);
});

it('ignores slices without a name', function () {
    config(['kiosk.wheel.slices' => [['label' => null, 'wins' => '1', 'chance' => null, 'stock' => null], wheelSlice('Free dessert')]]);

    $result = app(SpinWheel::class)->handle(wheelGuest());

    expect($result['slices']->pluck('label')->all())->toBe(['Free dessert']);
});

it('does not spin when the wheel is closed', function (array $wheel) {
    config(['kiosk.wheel' => $wheel]);

    expect(app(SpinWheel::class)->handle(wheelGuest()))->toBeNull();

    $this->assertDatabaseEmpty(Entry::class);
})->with([
    'switched off by staff' => [['is_open' => '0', 'slices' => [['label' => 'Dinner', 'wins' => true, 'chance' => 1, 'stock' => null]]]],
    'no prizes left to win' => [['is_open' => '1', 'slices' => [
        ['label' => 'Dinner', 'wins' => true, 'chance' => 1, 'stock' => 0],
        ['label' => 'So close!', 'wins' => false, 'chance' => 1, 'stock' => null],
    ]]],
    'every prize has a chance of 0' => [['is_open' => '1', 'slices' => [
        ['label' => 'Dinner', 'wins' => true, 'chance' => 0, 'stock' => null],
        ['label' => 'So close!', 'wins' => false, 'chance' => 1, 'stock' => null],
    ]]],
]);
