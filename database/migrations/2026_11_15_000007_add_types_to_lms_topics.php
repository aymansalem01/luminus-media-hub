<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lms_topics', function (Blueprint $table) {
            // page (written), file, video, image, audio, link, drawing
            $table->string('type', 16)->default('page')->after('lesson_id');
            $table->string('file_mime', 100)->nullable()->after('file_name');
        });
    }

    public function down(): void
    {
        Schema::table('lms_topics', fn (Blueprint $table) => $table->dropColumn(['type', 'file_mime']));
    }
};
