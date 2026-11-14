<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scm_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('scm_courses')->cascadeOnDelete();
            $table->string('title_ar');
            $table->string('title_en')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['course_id', 'position']);
        });

        Schema::create('scm_lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_id')->constrained('scm_modules')->cascadeOnDelete();
            $table->string('title_ar');
            $table->string('title_en')->nullable();
            $table->text('content_ar')->nullable();
            $table->text('content_en')->nullable();
            $table->string('type', 20)->default('text');
            $table->string('file_path')->nullable();
            $table->string('file_original_name')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['module_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scm_lessons');
        Schema::dropIfExists('scm_modules');
    }
};
