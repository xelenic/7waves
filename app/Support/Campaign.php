<?php

namespace App\Support;

use Illuminate\Support\Carbon;

class Campaign
{
    public static function opensAt(): Carbon
    {
        return Carbon::parse(config('kiosk.opens_at'));
    }

    public static function closesAt(): Carbon
    {
        return Carbon::parse(config('kiosk.closes_at'));
    }

    public static function isOpen(): bool
    {
        return now()->gte(self::opensAt()) && ! self::hasEnded();
    }

    public static function hasEnded(): bool
    {
        return now()->gte(self::closesAt());
    }
}
