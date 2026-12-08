<?php

use App\Support\WhatsAppNumber;

it('normalizes what guests type to international digits', function (string $input, string $expected) {
    expect(WhatsAppNumber::normalize($input))->toBe($expected);
})->with([
    'local' => ['0771234567', '94771234567'],
    'local with spaces and dashes' => ['077 123-4567', '94771234567'],
    'without leading zero' => ['771234567', '94771234567'],
    'country code' => ['94771234567', '94771234567'],
    'country code with plus' => ['+94 77 123 4567', '94771234567'],
    'country code with 00' => ['0094771234567', '94771234567'],
    'foreign number' => ['+44 7911 123456', '447911123456'],
]);

it('rejects input that cannot be a WhatsApp number', function (string $input) {
    expect(WhatsAppNumber::normalize($input))->toBeNull();
})->with([
    'too short' => ['07712345'],
    'too long' => ['07712345678'],
    'landline' => ['0112345678'],
    'letters' => ['077ABC4567'],
    'invalid Sri Lankan number with plus' => ['+94112345678'],
    'foreign number without a country code' => ['447911123456'],
]);

it('hides the middle digits when masking', function () {
    expect(WhatsAppNumber::mask('94771234567'))->toBe('+9477 ••• ••67');
});
