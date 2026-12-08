<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Spin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SpinController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100']]);

        return view('admin.spins', [
            'spins' => Spin::query()
                ->with('entry')
                ->when(filled($filters['search'] ?? null), fn ($query) => $query
                    ->whereHas('entry', fn ($query) => $query->filter($filters)))
                ->latest()
                ->orderByDesc('id')
                ->paginate(25)
                ->withQueryString(),
            'search' => $filters['search'] ?? '',
            'totalSpins' => Spin::count(),
            'totalPrizes' => Spin::whereNotNull('prize')->count(),
            'totalClaimed' => Spin::whereNotNull('claimed_at')->count(),
        ]);
    }

    /**
     * Mark a prize as handed over, or undo that.
     */
    public function update(Request $request, Spin $spin): RedirectResponse
    {
        $request->validate(['claimed' => ['required', 'boolean']]);

        abort_if($spin->prize === null, 404);

        $spin->update(['claimed_at' => $request->boolean('claimed') ? now() : null]);

        return back();
    }
}
