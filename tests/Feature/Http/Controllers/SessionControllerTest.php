<?php

use App\Models\User;

it('signs staff in and out', function () {
    $user = User::factory()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/admin');
    $this->assertAuthenticatedAs($user);

    $this->post('/logout')->assertRedirect('/login');
    $this->assertGuest();
});

it('rejects a wrong password', function () {
    $user = User::factory()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])
        ->assertSessionHasErrors(['email' => 'That email and password do not match.']);

    $this->assertGuest();
});

it('returns 429 after five attempts in a minute', function () {
    $this->freezeTime();

    foreach (range(1, 5) as $attempt) {
        $this->post('/login', ['email' => 'staff@example.com', 'password' => 'wrong'])->assertRedirect();
    }

    $this->post('/login', ['email' => 'staff@example.com', 'password' => 'wrong'])->assertTooManyRequests();
});

it('redirects visitors who are not signed in to the login page', function (string $method, string $uri) {
    $this->call($method, $uri)->assertRedirect('/login');
})->with([
    ['GET', '/admin'],
    ['GET', '/admin/leads'],
    ['GET', '/admin/leads.csv'],
    ['DELETE', '/admin/leads/1'],
    ['GET', '/admin/settings'],
    ['PUT', '/admin/settings'],
    ['GET', '/admin/draw'],
    ['POST', '/admin/draw'],
    ['GET', '/admin/winners'],
    ['PATCH', '/admin/winners/1'],
    ['POST', '/admin/winners/1/replacement'],
]);

it('explains how to create a login only while there are none', function () {
    $this->get('/login')->assertSee('php artisan kiosk:staff');

    User::factory()->create();

    $this->get('/login')->assertDontSee('php artisan kiosk:staff');
});
