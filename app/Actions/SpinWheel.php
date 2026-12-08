<?php

namespace App\Actions;

use App\Models\Entry;
use App\Support\Wheel;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SpinWheel
{
    /**
     * Give a guest their turn on the wheel, or return null when the wheel is closed.
     *
     * Turns are taken one at a time, so two kiosks can never give away the same last prize.
     *
     * @param  array{name: string, whatsapp: string, bill_number: string}  $guest
     * @param  Entry|null  $entry  the bill's existing entry, when it is already in the draw
     * @return array{slices: Collection<int, array{label: string, wins: bool, chance: int}>, landed: int}|null
     */
    public function handle(array $guest, ?Entry $entry = null): ?array
    {
        return Cache::lock('spin-wheel', 30)->block(10, fn () => DB::transaction(fn () => $this->spin($guest, $entry)));
    }

    /**
     * @param  array{name: string, whatsapp: string, bill_number: string}  $guest
     * @return array{slices: Collection<int, array{label: string, wins: bool, chance: int}>, landed: int}|null
     */
    private function spin(array $guest, ?Entry $entry): ?array
    {
        $slices = Wheel::slices();

        if (! Wheel::isOpen($slices)) {
            return null;
        }

        $landed = $this->pick($slices);
        $entry ??= Entry::create($guest);
        $entry->spin()->create(['prize' => $slices[$landed]['wins'] ? $slices[$landed]['label'] : null]);

        return ['slices' => $slices, 'landed' => $landed];
    }

    /**
     * Pick a slice at random. A slice with twice the chance comes up twice as often.
     *
     * @param  Collection<int, array{label: string, wins: bool, chance: int}>  $slices
     */
    private function pick(Collection $slices): int
    {
        $ticket = random_int(1, $slices->sum('chance'));

        return $slices->search(function (array $slice) use (&$ticket): bool {
            $ticket -= $slice['chance'];

            return $ticket <= 0;
        });
    }
}
