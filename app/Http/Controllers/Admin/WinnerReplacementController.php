<?php

namespace App\Http\Controllers\Admin;

use App\Actions\DrawWinners;
use App\Http\Controllers\Controller;
use App\Models\Winner;
use Illuminate\Http\RedirectResponse;

class WinnerReplacementController extends Controller
{
    /**
     * Disqualify a winner who cannot claim and draw a backup for the same place.
     */
    public function store(Winner $winner, DrawWinners $drawWinners): RedirectResponse
    {
        if ($winner->disqualified_at !== null) {
            return back()->with('error', "{$winner->entry->name} has already been replaced.");
        }

        $winner->update(['disqualified_at' => now()]);

        $drawWinners->handle();

        $replacement = Winner::query()->standing()->with('entry')->firstWhere('place', $winner->place);

        return $replacement === null
            ? back()->with('error', "{$winner->entry->name} was disqualified, but there are no entries left to draw a backup from.")
            : back()->with('status', "{$replacement->entry->name} replaces {$winner->entry->name}.");
    }
}
