<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name_en');
            $table->string('name_ar');
        });

        // Reference data the application cannot run without.
        DB::table('roles')->insert([
            ['code' => 'admin', 'name_en' => 'Administrator', 'name_ar' => 'مدير'],
            ['code' => 'instructor', 'name_en' => 'Instructor', 'name_ar' => 'مدرّب'],
            ['code' => 'student', 'name_en' => 'Student', 'name_ar' => 'طالب'],
        ]);

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->after('email')->constrained('roles')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('role_id');
        });

        Schema::dropIfExists('roles');
    }
};
