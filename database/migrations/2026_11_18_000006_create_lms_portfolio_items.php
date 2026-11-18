<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A college student's portfolio: their own work, as an uploaded file or a
 * link (YouTube, Vimeo, Google Drive …). Private, or shared with the college.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_portfolio_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('kind', 8);                 // image, video, audio, file, link
            $table->string('file_path')->nullable();   // private disk, never public
            $table->string('file_name')->nullable();
            $table->string('file_mime', 100)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('link_url', 500)->nullable();
            $table->string('visibility', 8)->default('private'); // private, shared
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_portfolio_items');
    }
};
