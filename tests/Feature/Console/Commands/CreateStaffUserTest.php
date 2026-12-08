<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('creates a login and resets its password when run again', function () {
    $this->artisan('kiosk:staff staff@example.com')->expectsQuestion('Password (at least 8 characters)', 'first-password')->assertSuccessful();
    $this->artisan('kiosk:staff staff@example.com')->expectsQuestion('Password (at least 8 characters)', 'second-password')->assertSuccessful();

    expect(Hash::check('second-password', User::sole()->password))->toBeTrue();
});

it('rejects a short password', function () {
    $this->artisan('kiosk:staff staff@example.com')->expectsQuestion('Password (at least 8 characters)', 'short')->assertFailed();

    $this->assertDatabaseEmpty(User::class);
});
