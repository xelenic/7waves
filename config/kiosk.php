<?php

/*
 * The campaign dates, minimum bill, links, prizes, prize wheel and CSV export below
 * are the starting values. Once staff save the admin Settings page, the saved values
 * replace them (see the ApplySavedSettings middleware).
 */

return [

    /*
    |--------------------------------------------------------------------------
    | Campaign Window
    |--------------------------------------------------------------------------
    |
    | Guests can enter from "opens_at" until just before "closes_at". The live
    | winner draw stays in rehearsal mode until entries have closed. Times are
    | in the application timezone (Asia/Colombo).
    |
    */

    'opens_at' => env('KIOSK_OPENS_AT', '2026-12-01 00:00:00'),

    'closes_at' => env('KIOSK_CLOSES_AT', '2026-12-25 00:00:00'),

    'minimum_bill' => (int) env('KIOSK_MINIMUM_BILL', 4000),

    /*
    |--------------------------------------------------------------------------
    | Kiosk Device Key
    |--------------------------------------------------------------------------
    |
    | Only a browser that opened "/?key=..." with this key can submit entries,
    | which keeps people from entering the draw from home. In production the
    | kiosk refuses to load until a key is set.
    |
    */

    'device_key' => env('KIOSK_DEVICE_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Public URL
    |--------------------------------------------------------------------------
    |
    | Guests open the photo QR code on their own phones, so it must point to an
    | address their phones can reach. Leave empty to use the address the kiosk
    | itself is using.
    |
    */

    'public_url' => env('KIOSK_PUBLIC_URL'),

    /*
    |--------------------------------------------------------------------------
    | Official Seven Waves Pages
    |--------------------------------------------------------------------------
    */

    'review_url' => env('KIOSK_GOOGLE_REVIEW_URL'),

    'social_urls' => [
        'Instagram' => env('KIOSK_INSTAGRAM_URL'),
        'TikTok' => env('KIOSK_TIKTOK_URL'),
        'Facebook' => env('KIOSK_FACEBOOK_URL'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Prizes
    |--------------------------------------------------------------------------
    |
    | Keyed by finishing place. The draw picks one winner for every place.
    |
    */

    'prizes' => [
        1 => 'Royal Family Dinner for 4 Persons',
        2 => 'Special Dinner for 2 Persons',
        3 => 'Special Dinner for 1 Person',
        4 => '15% Discount on Next Bill',
        5 => '15% Discount on Next Bill',
        6 => '15% Discount on Next Bill',
        7 => '15% Discount on Next Bill',
        8 => '15% Discount on Next Bill',
        9 => '15% Discount on Next Bill',
        10 => '15% Discount on Next Bill',
    ],

    /*
    |--------------------------------------------------------------------------
    | Prize Wheel
    |--------------------------------------------------------------------------
    |
    | The slices on the wheel at "/wheel". "chance" is relative to the other
    | slices, and these add up to 100 so each one reads as a percentage. A prize
    | leaves the wheel after it has been won "stock" times. Null is unlimited.
    |
    */

    'wheel' => [
        'is_open' => true,
        'slices' => [
            1 => ['label' => '10% off next bill', 'wins' => true, 'chance' => 15, 'stock' => null],
            2 => ['label' => 'Free soft drink', 'wins' => true, 'chance' => 20, 'stock' => 100],
            3 => ['label' => 'So close!', 'wins' => false, 'chance' => 15, 'stock' => null],
            4 => ['label' => 'Free dessert', 'wins' => true, 'chance' => 8, 'stock' => 30],
            5 => ['label' => '5% off next bill', 'wins' => true, 'chance' => 20, 'stock' => null],
            6 => ['label' => 'Free mocktail', 'wins' => true, 'chance' => 6, 'stock' => 20],
            7 => ['label' => 'Better luck next time', 'wins' => false, 'chance' => 15, 'stock' => null],
            8 => ['label' => 'Dinner for 2', 'wins' => true, 'chance' => 1, 'stock' => 1],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Leads CSV Export
    |--------------------------------------------------------------------------
    |
    | The available rows and columns are listed in App\Support\LeadCsv.
    |
    */

    'export' => [
        'rows' => 'guest',
        'columns' => ['name', 'whatsapp', 'entries', 'bill_numbers', 'last_entry'],
    ],

];
