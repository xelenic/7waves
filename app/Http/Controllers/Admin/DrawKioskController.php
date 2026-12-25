<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Winner;
use App\Support\Campaign;
use Illuminate\View\View;

class DrawKioskController extends Controller
{
    /**
     * The Christmas draw on the portrait kiosk screen. Each start draws new
     * winners, until staff start contacting them; after that it only reveals them.
     */
    public function __invoke(): View
    {
        return view('admin.draw-kiosk', [
            'isRehearsal' => ! Campaign::hasEnded(),
            'alreadyDrawn' => Campaign::hasEnded() && Winner::query()->standing()->exists(),
            'isLocked' => Campaign::hasEnded() && Winner::query()->handledByStaff()->exists(),
            'prizes' => config('kiosk.prizes'),
        ]);
    }
}
