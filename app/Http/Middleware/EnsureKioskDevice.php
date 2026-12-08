<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

class EnsureKioskDevice
{
    private const COOKIE = 'kiosk_device';

    /**
     * Only let the restaurant's own kiosk through.
     *
     * Opening the kiosk once with "?key=..." stores the key in an encrypted
     * cookie. Using that address as the kiosk browser's start page means it
     * still works if the browser clears its cookies on restart.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $deviceKey = (string) config('kiosk.device_key');

        if ($deviceKey === '') {
            abort_if(app()->isProduction(), 403, 'Set KIOSK_DEVICE_KEY to activate this kiosk.');

            return $next($request);
        }

        if ($request->isMethod('GET') && hash_equals($deviceKey, (string) $request->query('key'))) {
            return redirect()->to($request->url())->withCookie(Cookie::forever(self::COOKIE, $deviceKey));
        }

        abort_unless(
            hash_equals($deviceKey, (string) $request->cookie(self::COOKIE)),
            403,
            'This device is not activated as the Seven Waves kiosk.',
        );

        return $next($request);
    }
}
