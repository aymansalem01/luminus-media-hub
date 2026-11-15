<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lms_courses', function (Blueprint $table) {
            // The intake this run of the course belongs to, e.g. "Fall 2026".
            $table->string('intake', 100)->nullable()->after('code')->index();
            // The course this one was copied from, when it was made for a new intake.
            $table->foreignId('copied_from_id')->nullable()->constrained('lms_courses')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('lms_courses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('copied_from_id');
            $table->dropIndex(['intake']);
            $table->dropColumn('intake');
        });
    }
};
