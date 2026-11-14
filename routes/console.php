<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('scm:role {email} {role}', function (string $email, string $role) {
    if (! in_array($role, Role::codes(), true)) {
        $this->error('Role must be one of: '.implode(', ', Role::codes()));

        return 1;
    }

    $user = User::where('email', $email)->first();

    if (! $user) {
        $this->error("No user with email {$email}.");

        return 1;
    }

    $user->role_id = Role::idFor($role);
    $user->save();

    $this->info("{$user->name} is now {$role}.");

    return 0;
})->purpose('Assign a role (admin, instructor, student) to a user by email');
