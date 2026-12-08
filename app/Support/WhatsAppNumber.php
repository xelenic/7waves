<?php

namespace App\Support;

class WhatsAppNumber
{
    /**
     * Convert what a guest typed into international digits, e.g. "077 123 4567" to "94771234567".
     *
     * Returns null when the input cannot be a WhatsApp number. Numbers from
     * outside Sri Lanka must include their country code after "+" or "00".
     */
    public static function normalize(string $input): ?string
    {
        $number = preg_replace('/[\s\-().]/', '', $input);
        $number = preg_replace('/^00/', '+', $number);

        if (preg_match('/^(?:\+?94|0)?(7\d{8})$/', $number, $matches)) {
            return '94'.$matches[1];
        }

        if (preg_match('/^\+(?!94)([1-9]\d{7,14})$/', $number, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Hide the middle of a number so it can be shown on a livestream.
     */
    public static function mask(string $number): string
    {
        return '+'.substr($number, 0, 4).' ••• ••'.substr($number, -2);
    }
}
