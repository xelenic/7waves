<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Winner;
use App\Support\Campaign;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WinnerController extends Controller
{
    public function index(): View
    {
        $winners = Winner::query()->with('entry')->orderBy('place')->orderBy('id')->get();

        return view('admin.winners', [
            'standingWinners' => $winners->whereNull('disqualified_at')->keyBy('place'),
            'disqualifiedWinners' => $winners->whereNotNull('disqualified_at'),
            'hasDrawn' => $winners->isNotEmpty(),
            'hasEnded' => Campaign::hasEnded(),
            'prizes' => config('kiosk.prizes'),
        ]);
    }

    /**
     * Tick or untick one item on the winner's claim checklist.
     */
    public function update(Request $request, Winner $winner): RedirectResponse
    {
        $validated = $request->validate([
            'item' => ['required', Rule::in(array_keys(Winner::CHECKLIST))],
            'done' => ['required', 'boolean'],
        ]);

        $winner->update([$validated['item'] => $request->boolean('done') ? now() : null]);

        return back();
    }
}
