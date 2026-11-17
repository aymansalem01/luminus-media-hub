<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Matches the college study plans:
 * - programs have an official code (6101, M253…) and total credit hours;
 * - a course is a university, faculty or program (stream) requirement;
 * - one course can belong to several programs;
 * - courses have credit hours and prerequisites.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lms_programs', function (Blueprint $table) {
            $table->string('code', 32)->nullable()->unique()->after('id');
            $table->unsignedSmallInteger('credit_hours')->nullable()->after('qualification');
        });

        Schema::create('lms_course_program', function (Blueprint $table) {
            $table->foreignId('course_id')->constrained('lms_courses')->cascadeOnDelete();
            $table->foreignId('program_id')->constrained('lms_programs')->cascadeOnDelete();
            $table->primary(['course_id', 'program_id']);
        });

        Schema::create('lms_course_prerequisites', function (Blueprint $table) {
            $table->foreignId('course_id')->constrained('lms_courses')->cascadeOnDelete();
            $table->foreignId('prerequisite_id')->constrained('lms_courses')->cascadeOnDelete();
            $table->primary(['course_id', 'prerequisite_id']);
        });

        Schema::table('lms_courses', function (Blueprint $table) {
            $table->string('requirement', 16)->default('program')->after('is_university_requirement')->index();
            $table->unsignedTinyInteger('credit_hours')->nullable()->after('requirement');
        });

        // Carry over what is already there.
        DB::table('lms_courses')->where('is_university_requirement', true)->update(['requirement' => 'university']);
        foreach (DB::table('lms_courses')->whereNotNull('program_id')->get(['id', 'program_id']) as $row) {
            DB::table('lms_course_program')->insertOrIgnore(['course_id' => $row->id, 'program_id' => $row->program_id]);
        }

        Schema::table('lms_courses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('program_id');
            $table->dropColumn('is_university_requirement');
        });
    }

    public function down(): void
    {
        Schema::table('lms_courses', function (Blueprint $table) {
            $table->foreignId('program_id')->nullable()->after('id')->constrained('lms_programs')->nullOnDelete();
            $table->boolean('is_university_requirement')->default(false)->after('program_id');
        });
        DB::table('lms_courses')->where('requirement', 'university')->update(['is_university_requirement' => true]);
        foreach (DB::table('lms_course_program')->get() as $row) {
            DB::table('lms_courses')->where('id', $row->course_id)->whereNull('program_id')->update(['program_id' => $row->program_id]);
        }
        Schema::table('lms_courses', function (Blueprint $table) {
            $table->dropIndex(['requirement']);
            $table->dropColumn(['requirement', 'credit_hours']);
        });
        Schema::dropIfExists('lms_course_prerequisites');
        Schema::dropIfExists('lms_course_program');
        Schema::table('lms_programs', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn(['code', 'credit_hours']);
        });
    }
};
