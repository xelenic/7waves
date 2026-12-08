<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEntryRequest;
use App\Models\Entry;
use App\Support\Campaign;
use Illuminate\Http\JsonResponse;

class EntryController extends Controller
{
    public function store(StoreEntryRequest $request): JsonResponse
    {
        abort_unless(Campaign::isOpen(), 403, 'Entries are closed.');

        $entry = $request->reusableEntry() ?? Entry::create($request->validated());

        return response()->json([
            'photo_upload_url' => route('entries.photo.store', $entry, absolute: false),
        ], 201);
    }
}
