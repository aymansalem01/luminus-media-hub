<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scm_courses', function (Blueprint $table) {
            // Last day of the course. Film courses give tool access until this day.
            $table->date('ends_at')->nullable()->after('status');
            // Staff switch: people may register themselves for this course.
            $table->boolean('allow_self_signup')->default(false)->after('ends_at');
        });

        Schema::table('scm_enrollments', function (Blueprint $table) {
            // Self sign-ups wait as "pending" until staff approve them.
            $table->string('status', 16)->default('approved')->after('source')->index();
        });
    }

    public function down(): void
    {
        Schema::table('scm_enrollments', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn('status');
        });

        Schema::table('scm_courses', function (Blueprint $table) {
            $table->dropColumn(['ends_at', 'allow_self_signup']);
        });
    }
};
