<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['code' => Role::ADMIN, 'name_en' => 'Administrator', 'name_ar' => 'مدير'],
            ['code' => Role::INSTRUCTOR, 'name_en' => 'Instructor', 'name_ar' => 'مدرّب'],
            ['code' => Role::STUDENT, 'name_en' => 'Student', 'name_ar' => 'طالب'],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['code' => $role['code']], $role);
        }

        Role::flushCache();
    }
}
