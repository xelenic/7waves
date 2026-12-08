<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use App\Support\QrCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EntryPhotoController extends Controller
{
    public function store(Request $request, Entry $entry): JsonResponse
    {
        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg', 'max:5120'],
        ]);

        $previousPath = $entry->photo_path;

        $entry->update(['photo_path' => $request->file('photo')->store('photos')]);

        if ($previousPath !== null) {
            Storage::delete($previousPath);
        }

        $baseUrl = rtrim(config('kiosk.public_url') ?: $request->root(), '/');

        return response()->json([
            'qr' => QrCode::svg($baseUrl.route('photos.show', $entry, absolute: false)),
        ], 201);
    }
}
