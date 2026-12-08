<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Entry;
use App\Models\Winner;
use App\Support\Campaign;
use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const CHART_DAYS = 31;

    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'totalGuests' => Entry::distinct()->count('whatsapp'),
            'totalEntries' => Entry::count(),
            'entriesToday' => Entry::where('created_at', '>=', today())->count(),
            'totalPhotos' => Entry::whereNotNull('photo_path')->count(),
            'dailyEntries' => $this->dailyEntries(),
            'latestEntries' => Entry::query()->latest()->orderByDesc('id')->limit(5)->get(),
            'isOpen' => Campaign::isOpen(),
            'hasEnded' => Campaign::hasEnded(),
            'opensAt' => Campaign::opensAt(),
            'closesAt' => Campaign::closesAt(),
            'hasDrawn' => Winner::query()->exists(),
            'missingLinks' => array_keys(array_filter(
                ['Google review' => config('kiosk.review_url'), ...config('kiosk.social_urls')],
                blank(...),
            )),
        ]);
    }

    /**
     * Count entries for each campaign day so far, including days without any.
     *
     * @return Collection<int, array{date: Carbon, count: int}>
     */
    private function dailyEntries(): Collection
    {
        $lastDay = Campaign::closesAt()->subSecond()->min(now())->startOfDay();
        $firstDay = Campaign::opensAt()->startOfDay()->max($lastDay->copy()->subDays(self::CHART_DAYS - 1));

        $counts = Entry::query()
            ->where('created_at', '>=', $firstDay)
            ->selectRaw('date(created_at) as day, count(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        return collect(CarbonPeriod::create($firstDay, $lastDay))->map(fn ($date): array => [
            'date' => Carbon::instance($date),
            'count' => (int) $counts->get($date->toDateString(), 0),
        ])->values();
    }
}
