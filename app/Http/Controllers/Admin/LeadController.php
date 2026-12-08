<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\FilterLeadsRequest;
use App\Models\Entry;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LeadController extends Controller
{
    public function index(FilterLeadsRequest $request): View
    {
        $filters = array_filter($request->validated(), filled(...));
        $filteredEntries = Entry::query()->filter($filters);

        return view('admin.leads', [
            'entries' => $filteredEntries->clone()->with('winner')->latest()->orderByDesc('id')->paginate(25)->withQueryString(),
            'totalGuests' => $filteredEntries->clone()->distinct()->count('whatsapp'),
            'filters' => $filters,
        ]);
    }

    public function destroy(Entry $entry): RedirectResponse
    {
        if ($entry->winner()->exists()) {
            return back()->with('error', "{$entry->name} was picked in the draw, so this lead cannot be deleted.");
        }

        $entry->delete();

        return back()->with('status', "Deleted {$entry->name}, bill {$entry->bill_number}.");
    }
}
