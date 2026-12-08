<?php

namespace App\Support;

use App\Models\Spin;
use Illuminate\Support\Collection;

class Wheel
{
    /**
     * The slices guests can land on right now. A prize leaves the wheel once all of it has been won.
     *
     * @return Collection<int, array{label: string, wins: bool, chance: int}>
     */
    public static function slices(): Collection
    {
        $wonCounts = self::wonCounts();

        return collect(config('kiosk.wheel.slices'))
            ->filter(fn (array $slice): bool => filled($slice['label'])
                && (blank($slice['stock']) || $wonCounts->get($slice['label'], 0) < (int) $slice['stock']))
            ->map(fn (array $slice): array => [
                'label' => $slice['label'],
                'wins' => (bool) $slice['wins'],
                'chance' => (int) $slice['chance'],
            ])
            ->values();
    }

    /**
     * How many times each prize has been won, keyed by its name.
     *
     * @return Collection<string, int>
     */
    public static function wonCounts(): Collection
    {
        return Spin::query()
            ->whereNotNull('prize')
            ->selectRaw('prize, count(*) as total')
            ->groupBy('prize')
            ->pluck('total', 'prize');
    }

    /**
     * Guests can spin while staff have the wheel switched on and a prize with a chance above 0 is left to win.
     *
     * @param  Collection<int, array{label: string, wins: bool, chance: int}>  $slices
     */
    public static function isOpen(Collection $slices): bool
    {
        return config('kiosk.wheel.is_open') && $slices->contains(fn (array $slice): bool => $slice['wins'] && $slice['chance'] > 0);
    }
}
