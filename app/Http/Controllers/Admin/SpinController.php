<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateSpinRequest;
use App\Models\Spin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

    public function edit(Spin $spin): View
    {
        $spin->load('entry.winner');

        return view('admin.spins-edit', [
            'spin' => $spin,
            'prizes' => UpdateSpinRequest::prizeOptionsFor($spin),
        ]);
    }

    /**
     * Correct the prize, the hand-over and the guest's details. The guest's details are shared with their lead.
     */
    public function update(UpdateSpinRequest $request, Spin $spin): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($spin, $validated, $request): void {
            $spin->entry->update([
                'name' => $validated['name'],
                'whatsapp' => $validated['whatsapp'],
                'bill_number' => $validated['bill_number'],
            ]);

            $spin->update([
                'prize' => $validated['prize'],
                'claimed_at' => $request->handedOverAt(),
            ]);
        });

        return redirect()->route('admin.spins.index')->with('status', "Saved the spin for {$spin->entry->name}.");
    }

    /**
     * Remove a spin. The guest's lead stays, so they can spin again with the same bill.
     */
    public function destroy(Spin $spin): RedirectResponse
    {
        $spin->delete();

        $message = "Deleted the spin for {$spin->entry->name}, bill {$spin->entry->bill_number}.";

        return redirect()->route('admin.spins.index')->with('status', $message);
    }
}
