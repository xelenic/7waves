<?php

namespace App\Http\Controllers;

use App\Support\Campaign;
use App\Support\QrCode;
use Illuminate\View\View;

class KioskController extends Controller
{
    public function show(): View
    {
        return view('kiosk', [
            'isOpen' => Campaign::isOpen(),
            'hasEnded' => Campaign::hasEnded(),
            'reviewQr' => $this->qrCode(config('kiosk.review_url')),
            'socialQrs' => array_map($this->qrCode(...), config('kiosk.social_urls')),
        ]);
    }

    private function qrCode(?string $url): ?string
    {
        return filled($url) ? QrCode::svg($url) : null;
    }
}
