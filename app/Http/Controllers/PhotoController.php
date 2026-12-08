<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PhotoController extends Controller
{
    private const FILENAME = 'seven-waves-christmas.jpg';

    public function show(Entry $entry): View
    {
        abort_if($entry->photo_path === null, 404);

        return view('photo', ['entry' => $entry, 'filename' => self::FILENAME]);
    }

    public function image(Request $request, Entry $entry): StreamedResponse
    {
        abort_if($entry->photo_path === null || Storage::missing($entry->photo_path), 404);

        return $request->boolean('download')
            ? Storage::download($entry->photo_path, self::FILENAME)
            : Storage::response($entry->photo_path, self::FILENAME);
    }
}
