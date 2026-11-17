<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lms_programs', function (Blueprint $table) {
            // The level the program leads to: ba, diploma_2, diploma_1 (see config/lms.php).
            $table->string('qualification', 32)->nullable()->after('id')->index();
        });

        Schema::table('lms_courses', function (Blueprint $table) {
            // A general subject every student takes, whatever their program.
            $table->boolean('is_university_requirement')->default(false)->after('program_id');
        });
    }

    public function down(): void
    {
        Schema::table('lms_courses', fn (Blueprint $table) => $table->dropColumn('is_university_requirement'));
        Schema::table('lms_programs', function (Blueprint $table) {
            $table->dropIndex(['qualification']);
            $table->dropColumn('qualification');
        });
    }
};
