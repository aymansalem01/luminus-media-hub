<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Assignments, rubrics and grades, connected the way Brightspace connects them:
 * every assignment owns a grade item, and grading a submission writes the
 * student's entry for that item in the gradebook.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lms_programs', function (Blueprint $table) {
            $table->string('code', 16)->nullable()->unique()->after('id');
            $table->text('description_en')->nullable();
            $table->text('description_ar')->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            // A college student's program (LMS only).
            $table->foreignId('lms_program_id')->nullable()->constrained('lms_programs')->nullOnDelete();
        });

        Schema::create('lms_rubrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('lms_courses')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            // levels: [{id, title}], criteria: [{id, title, cells: [{level_id, points, description}]}]
            $table->json('levels');
            $table->json('criteria');
            $table->timestamps();
        });

        Schema::create('lms_grade_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('lms_courses')->cascadeOnDelete();
            $table->string('name');
            $table->decimal('max_score', 7, 2)->default(100);
            $table->decimal('weight_percent', 5, 2)->default(0);
            $table->string('linked_type', 16)->default('manual');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('lms_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('lms_courses')->cascadeOnDelete();
            $table->foreignId('grade_item_id')->nullable()->constrained('lms_grade_items')->nullOnDelete();
            $table->foreignId('rubric_id')->nullable()->constrained('lms_rubrics')->nullOnDelete();
            $table->string('title');
            $table->text('instructions')->nullable();
            $table->dateTime('due_at')->nullable()->index();
            $table->decimal('max_score', 7, 2)->default(100);
            $table->string('status', 16)->default('published');
            $table->timestamps();
        });

        Schema::create('lms_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained('lms_assignments')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->longText('text')->nullable();
            $table->string('link_url', 500)->nullable();
            $table->string('file_path')->nullable();
            $table->string('file_name')->nullable();
            $table->dateTime('submitted_at');
            $table->timestamps();
            $table->unique(['assignment_id', 'student_id']);
        });

        Schema::create('lms_grade_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grade_item_id')->constrained('lms_grade_items')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('score', 7, 2)->nullable();
            $table->text('feedback')->nullable();
            // Which rubric level was picked for each criterion: {criterion_id: level_id}
            $table->json('rubric_selection')->nullable();
            // Students only see an entry once it is released.
            $table->dateTime('released_at')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('graded_at')->nullable();
            $table->timestamps();
            $table->unique(['grade_item_id', 'student_id']);
        });
    }

    public function down(): void
    {
        foreach (['lms_grade_entries', 'lms_submissions', 'lms_assignments', 'lms_grade_items', 'lms_rubrics'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('lms_program_id'));
        Schema::table('lms_programs', fn (Blueprint $table) => $table->dropColumn(['code', 'description_en', 'description_ar']));
    }
};
