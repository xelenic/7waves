<?php

it('activates the kiosk with the device key and remembers it', function () {
    config(['kiosk.device_key' => 'secret-key']);

    $this->get('/?key=secret-key')
        ->assertRedirect('/')
        ->assertCookie('kiosk_device', 'secret-key');

    $this->withCookie('kiosk_device', 'secret-key')->get('/')->assertOk()->assertSee('Enter to Game');
});

it('returns 403 for a device that is not activated', function (string $method, string $uri) {
    config(['kiosk.device_key' => 'secret-key']);

    $this->call($method, $uri)->assertForbidden();
})->with([
    'no key' => ['GET', '/'],
    'wrong key' => ['GET', '/?key=guess'],
    'entry submitted from elsewhere' => ['POST', '/entries'],
    'wheel opened elsewhere' => ['GET', '/wheel'],
    'spin submitted from elsewhere' => ['POST', '/spins'],
]);

it('returns 403 in production when no device key is set', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->get('/')->assertForbidden();
});

beforeEach(fn () => $this->travelTo('2026-12-10 19:00:00'));
