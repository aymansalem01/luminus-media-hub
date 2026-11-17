<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Everything inside an ATHEER project (screenplay, notes, elements, crew,
 * shots, schedule …) as rows of the project. Which tables and columns are
 * allowed is decided by config/atheer.php, never by the browser.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('atheer_records', function (Blueprint $table) {
            $table->id();
            $table->uuid('project_id');
            $table->foreign('project_id')->references('id')->on('atheer_projects')->cascadeOnDelete();
            $table->string('table_name', 48);
            $table->string('record_id', 64);
            $table->json('data');
            $table->unsignedInteger('bytes')->default(0); // counts towards the owner's storage
            $table->timestamps();
            $table->unique(['project_id', 'table_name', 'record_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('atheer_records');
    }
};
