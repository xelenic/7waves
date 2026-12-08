<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApplySavedSettings
{
    /**
     * Let the values saved on the Settings page replace those in config/kiosk.php.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        foreach (Setting::query()->pluck('value', 'key') as $key => $value) {
            config(["kiosk.{$key}" => $value]);
        }

        return $next($request);
    }
}
