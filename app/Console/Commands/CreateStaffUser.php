<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

#[Signature('kiosk:staff {email : The email address the staff member signs in with}')]
#[Description('Create a staff login for the admin area, or reset its password')]
class CreateStaffUser extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $credentials = [
            'email' => $this->argument('email'),
            'password' => $this->secret('Password (at least 8 characters)'),
        ];

        $validator = Validator::make($credentials, [
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            $this->components->error($validator->errors()->first());

            return self::FAILURE;
        }

        User::updateOrCreate(
            ['email' => $credentials['email']],
            ['name' => 'Seven Waves staff', 'password' => $credentials['password']],
        );

        $this->components->info("{$credentials['email']} can now sign in at ".route('login'));

        return self::SUCCESS;
    }
}
