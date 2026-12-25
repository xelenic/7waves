<?php

namespace App\Http\Controllers\Admin;

use App\Actions\DrawWinners;
use App\Http\Controllers\Controller;
use App\Models\Entry;
use App\Models\Winner;
use App\Support\Campaign;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class DrawController extends Controller
{
    private const REHEARSAL_NAMES = [
        'Sample Guest A', 'Sample Guest B', 'Sample Guest C', 'Sample Guest D', 'Sample Guest E',
        'Sample Guest F', 'Sample Guest G', 'Sample Guest H', 'Sample Guest I', 'Sample Guest J',
    ];

    /** How many bill numbers to send for the shuffle before each winner. */
    private const SHUFFLED_BILLS = 40;

    public function show(): View
    {
        return view('admin.draw', [
            'isRehearsal' => ! Campaign::hasEnded(),
            'alreadyDrawn' => Campaign::hasEnded() && Winner::query()->standing()->exists(),
            'prizes' => config('kiosk.prizes'),
        ]);
    }

    /**
     * Draw the winners, or return the existing ones if the draw already happened.
     */
    public function store(DrawWinners $drawWinners): JsonResponse
    {
        if (! Campaign::hasEnded()) {
            return $this->rehearsal();
        }

        if (Winner::query()->doesntExist()) {
            $drawWinners->handle();
        }

        return $this->winners();
    }

    /**
     * Replace the winners with a new random draw, until staff start contacting them.
     */
    public function update(DrawWinners $drawWinners): JsonResponse
    {
        if (! Campaign::hasEnded()) {
            return $this->rehearsal();
        }

        abort_unless($drawWinners->redraw(), 409, 'Staff have started contacting the winners, so the draw is locked.');

        return $this->winners();
    }

    /**
     * The standing winners, with bill numbers from the draw to shuffle on screen before each one.
     */
    private function winners(): JsonResponse
    {
        $winners = Winner::query()->standing()->with('entry')->orderBy('place')->get();

        return response()->json([
            'winners' => $winners->map(fn (Winner $winner): array => [
                'place' => $winner->place,
                'name' => $winner->entry->name,
                'whatsapp' => $winner->entry->maskedWhatsapp(),
                'bill_number' => $winner->entry->bill_number,
            ]),
            'bills' => Entry::query()->inDraw()->inRandomOrder()->limit(self::SHUFFLED_BILLS)->pluck('bill_number')->unique()->values(),
        ]);
    }

    /**
     * Made-up winners, so staff can practise without touching real entries.
     */
    private function rehearsal(): JsonResponse
    {
        return response()->json([
            'winners' => collect(config('kiosk.prizes'))->keys()->map(fn (int $place, int $index): array => [
                'place' => $place,
                'name' => self::REHEARSAL_NAMES[$index % count(self::REHEARSAL_NAMES)],
                'whatsapp' => '+9470 ••• ••00',
                'bill_number' => 'SAMPLE-'.($index + 1),
            ]),
            'bills' => collect(range(1, 20))->map(fn (int $number): string => "SAMPLE-{$number}"),
        ]);
    }
}
