<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Semesters (First, Second, Summer — with dates) and intakes (a program's
 * group of students who start together, e.g. F1026). A course offering is a
 * subject taught to one intake in one semester; the subject is the master
 * course from the study plan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_semesters', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();           // 20261 = first semester of 2026/2027
            $table->string('type', 16);                     // first, second, summer
            $table->string('academic_year', 9);             // 2026/2027
            $table->date('starts_on');
            $table->date('ends_on');
            $table->timestamps();
        });

        Schema::table('lms_programs', function (Blueprint $table) {
            // The letters intake codes start with: F → F1026, or BA1026-F for a BA.
            $table->string('intake_prefix', 8)->nullable()->after('code');
        });

        Schema::create('lms_intakes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->nullable()->constrained('lms_programs')->nullOnDelete();
            $table->string('code', 32)->unique();
            $table->date('starts_on');
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('lms_intake_id')->nullable()->after('lms_program_id')->constrained('lms_intakes')->nullOnDelete();
        });

        Schema::table('lms_courses', function (Blueprint $table) {
            $table->foreignId('subject_id')->nullable()->after('id')->constrained('lms_courses')->nullOnDelete();
            $table->foreignId('intake_id')->nullable()->after('subject_id')->constrained('lms_intakes')->nullOnDelete();
            $table->foreignId('semester_id')->nullable()->after('intake_id')->constrained('lms_semesters')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('lms_courses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('semester_id');
            $table->dropConstrainedForeignId('intake_id');
            $table->dropConstrainedForeignId('subject_id');
        });
        Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('lms_intake_id'));
        Schema::dropIfExists('lms_intakes');
        Schema::table('lms_programs', fn (Blueprint $table) => $table->dropColumn('intake_prefix'));
        Schema::dropIfExists('lms_semesters');
    }
};
