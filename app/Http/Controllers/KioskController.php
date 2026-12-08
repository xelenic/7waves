<?php

namespace App\Http\Controllers;

use App\Support\Campaign;
use Illuminate\View\View;

class KioskController extends Controller
{
    public function show(): View
    {
        return view('kiosk', [
            'isOpen' => Campaign::isOpen(),
            'hasEnded' => Campaign::hasEnded(),
        ]);
    }
}
