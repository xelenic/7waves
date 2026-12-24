<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Winner;
use App\Support\Campaign;
use Illuminate\View\View;

class DrawKioskController extends Controller
{
    /**
     * The Christmas draw on the portrait kiosk screen. It runs the same draw as
     * the staff draw screen, so either one can reveal the winners.
     */
    public function __invoke(): View
    {
        return view('admin.draw-kiosk', [
            'isRehearsal' => ! Campaign::hasEnded(),
            'alreadyDrawn' => Campaign::hasEnded() && Winner::query()->standing()->exists(),
            'prizes' => config('kiosk.prizes'),
        ]);
    }
}
