<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The college LMS. Every table is prefixed lms_ and is separate from the
 * short-courses (scm_) tables: the two sections never share courses or enrolments.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_programs', function (Blueprint $table) {
            $table->id();
            $table->string('name_en');
            $table->string('name_ar');
            $table->timestamps();
        });

        Schema::create('lms_courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->nullable()->constrained('lms_programs')->nullOnDelete();
            $table->string('code', 32)->unique();
            $table->string('title_en');
            $table->string('title_ar');
            $table->text('description_en')->nullable();
            $table->text('description_ar')->nullable();
            $table->string('status', 16)->default('draft')->index();
            $table->timestamps();
        });

        Schema::create('lms_course_instructors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('lms_courses')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['course_id', 'user_id']);
        });

        Schema::create('lms_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('lms_courses')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['course_id', 'user_id']);
        });

        // A lesson is a unit or week; it holds topics.
        Schema::create('lms_lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('lms_courses')->cascadeOnDelete();
            $table->string('title_en');
            $table->string('title_ar');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('lms_topics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->constrained('lms_lessons')->cascadeOnDelete();
            $table->string('title_en');
            $table->string('title_ar');
            $table->longText('body_en')->nullable();
            $table->longText('body_ar')->nullable();
            $table->string('video_url', 500)->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        // Live classes are external meeting links only (Zoom, Teams, Meet).
        Schema::create('lms_live_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('lms_courses')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->dateTime('starts_at')->index();
            $table->unsignedSmallInteger('duration_minutes')->default(60);
            $table->string('meeting_url', 500);
            $table->string('recording_url', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['lms_live_sessions', 'lms_topics', 'lms_lessons', 'lms_enrollments', 'lms_course_instructors', 'lms_courses', 'lms_programs'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
