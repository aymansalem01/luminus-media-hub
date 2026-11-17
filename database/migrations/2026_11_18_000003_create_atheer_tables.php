<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ATHEER on the web: projects live on the server only, owned by one person
 * and shared by email with Editors (can change everything) and Viewers
 * (read-only). The project's content tables arrive with the editors.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('atheer_projects', function (Blueprint $table) {
            // String ids, as in the desktop app, so its editors work unchanged.
            $table->uuid('id')->primary();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('logline')->nullable();
            $table->string('genre', 100)->nullable();
            $table->string('status', 32)->default('development');
            $table->unsignedSmallInteger('shoot_days')->nullable();
            $table->string('shoot_start', 32)->nullable();
            $table->string('shoot_end', 32)->nullable();
            $table->json('title_page')->nullable();
            $table->timestamps();
            $table->index(['owner_id', 'updated_at']);
        });

        Schema::create('atheer_project_members', function (Blueprint $table) {
            $table->id();
            $table->uuid('project_id');
            $table->foreign('project_id')->references('id')->on('atheer_projects')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role', 16); // editor, viewer
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['project_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('atheer_project_members');
        Schema::dropIfExists('atheer_projects');
    }
};
