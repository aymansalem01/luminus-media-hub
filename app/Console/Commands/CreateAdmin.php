<?php

namespace App\Console\Commands;

use App\Enums\AccountType;
use App\Models\Role;
use App\Models\User;
use App\Notifications\SetPasswordNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Creates the first administrator (or another one) from the server console.
 * No password is typed or shown: a "set your password" email is sent.
 */
class CreateAdmin extends Command
{
    protected $signature = 'hub:create-admin {email} {name}';

    protected $description = 'Create a staff administrator account and email them a set-password link';

    public function handle(): int
    {
        $email = Str::lower(trim($this->argument('email')));
        $validator = Validator::make(['email' => $email], ['email' => ['required', 'email', 'unique:users,email']]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first('email'));

            return self::FAILURE;
        }

        $user = new User;
        $user->forceFill([
            'name' => $this->argument('name'),
            'email' => $email,
            'account_type' => AccountType::Staff,
            'role_id' => Role::idFor(Role::ADMIN),
            'password' => Hash::make(Str::random(64)),
        ])->save();

        $user->notify(new SetPasswordNotification(Password::broker()->createToken($user)));

        $this->info("Administrator {$email} created. A set-password email was sent.");

        return self::SUCCESS;
    }
}
