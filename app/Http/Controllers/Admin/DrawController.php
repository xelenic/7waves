<?php

namespace App\Http\Controllers\Admin;

use App\Actions\DrawWinners;
use App\Http\Controllers\Controller;
use App\Models\Winner;
use App\Support\Campaign;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DrawController extends Controller
{
    private const REHEARSAL_NAMES = [
        'Sample Guest A', 'Sample Guest B', 'Sample Guest C', 'Sample Guest D', 'Sample Guest E',
        'Sample Guest F', 'Sample Guest G', 'Sample Guest H', 'Sample Guest I', 'Sample Guest J',
    ];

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
            return response()->json(['winners' => $this->rehearsalWinners()]);
        }

        if (Winner::query()->doesntExist()) {
            $drawWinners->handle();
        }

        $winners = Winner::query()->standing()->with('entry')->orderBy('place')->get();

        return response()->json([
            'winners' => $winners->map(fn (Winner $winner): array => [
                'place' => $winner->place,
                'name' => $winner->entry->name,
                'whatsapp' => $winner->entry->maskedWhatsapp(),
                'bill_number' => $winner->entry->bill_number,
            ]),
        ]);
    }

    /**
     * Made-up winners, so staff can practise without touching real entries.
     *
     * @return Collection<int, array{place: int, name: string, whatsapp: string, bill_number: string}>
     */
    private function rehearsalWinners(): Collection
    {
        return collect(config('kiosk.prizes'))->keys()->map(fn (int $place, int $index): array => [
            'place' => $place,
            'name' => self::REHEARSAL_NAMES[$index % count(self::REHEARSAL_NAMES)],
            'whatsapp' => '+9470 ••• ••00',
            'bill_number' => 'SAMPLE-'.($index + 1),
        ]);
    }
}
