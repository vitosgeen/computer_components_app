<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class MakeAdmin extends Command
{
    protected $signature = 'app:make-admin {email}';

    protected $description = 'Make an account that can delete saved builds, or give it a new password';

    public function handle(): int
    {
        $input = ['email' => strtolower($this->argument('email')), 'password' => $this->secret('Password, at least 12 characters')];
        $check = Validator::make($input, ['email' => ['required', 'email', 'max:255'], 'password' => ['required', Password::min(12)]]);
        if ($check->fails()) {
            $this->error($check->errors()->first());

            return self::FAILURE;
        }
        $user = User::firstOrNew(['email' => $input['email']], ['name' => 'Admin']);
        $user->forceFill(['password' => $input['password'], 'is_admin' => true, 'email_verified_at' => now()])->save();
        $this->info("$user->email can sign in at ".route('login'));

        return self::SUCCESS;
    }
}
