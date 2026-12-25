<?php

namespace App\Actions;

use App\Models\Entry;
use App\Models\Winner;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DrawWinners
{
    /**
     * Fill every prize place that has no standing winner with a random guest.
     *
     * Every entry is one chance, but a WhatsApp number can only be drawn once,
     * so nobody wins twice and a disqualified guest is never drawn again.
     */
    public function handle(): void
    {
        Cache::lock('draw-winners', 30)->block(10, fn () => DB::transaction($this->fillVacantPlaces(...)));
    }

    /**
     * Throw away the winners and draw every place again.
     *
     * Refuses, and returns false, once staff have messaged, checked off or
     * replaced any winner, so nobody who has been told they won loses the prize.
     */
    public function redraw(): bool
    {
        return Cache::lock('draw-winners', 30)->block(10, fn (): bool => DB::transaction(function (): bool {
            if (Winner::query()->handledByStaff()->exists()) {
                return false;
            }

            Winner::query()->delete();
            $this->fillVacantPlaces();

            return true;
        }));
    }

    private function fillVacantPlaces(): void
    {
        $vacantPlaces = array_diff(
            array_keys(config('kiosk.prizes')),
            Winner::query()->standing()->pluck('place')->all(),
        );

        $drawnNumbers = Entry::query()->has('winner')->select('whatsapp');

        $numbersByEntry = Entry::query()
            ->whereNotIn('whatsapp', $drawnNumbers)
            ->inDraw()
            ->orderBy('id')
            ->pluck('whatsapp', 'id')
            ->all();

        foreach ($vacantPlaces as $place) {
            if ($numbersByEntry === []) {
                return;
            }

            $entryId = array_keys($numbersByEntry)[random_int(0, count($numbersByEntry) - 1)];

            Winner::create(['entry_id' => $entryId, 'place' => $place]);

            $drawnNumber = $numbersByEntry[$entryId];
            $numbersByEntry = array_filter($numbersByEntry, fn (string $number): bool => $number !== $drawnNumber);
        }
    }
}
