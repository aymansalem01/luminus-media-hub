<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scm_lessons', function (Blueprint $table) {
            // Stored in UTC; shown in the school's timezone.
            $table->timestamp('session_starts_at')->nullable()->after('position');
            $table->unsignedSmallInteger('session_duration_minutes')->nullable()->after('session_starts_at');
            $table->string('meeting_url', 2048)->nullable()->after('session_duration_minutes');
        });

        Schema::create('scm_lesson_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->constrained('scm_lessons')->cascadeOnDelete();
            $table->string('label');
            $table->string('url', 2048);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['lesson_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scm_lesson_links');

        Schema::table('scm_lessons', function (Blueprint $table) {
            $table->dropColumn(['session_starts_at', 'session_duration_minutes', 'meeting_url']);
        });
    }
};
