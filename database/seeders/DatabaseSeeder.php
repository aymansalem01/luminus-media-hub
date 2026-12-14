<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Local development accounts all use the password "password".
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);

        User::factory()->admin()->create([
            'name' => 'SCM Admin',
            'email' => 'admin@scm-academy.test',
        ]);

        User::factory()->instructor()->create([
            'name' => 'SCM Instructor',
            'email' => 'instructor@scm-academy.test',
        ]);

        User::factory()->student()->create([
            'name' => 'SCM Student',
            'email' => 'student@scm-academy.test',
        ]);

        $this->call(LmsBaselineSeeder::class);
    }
}
