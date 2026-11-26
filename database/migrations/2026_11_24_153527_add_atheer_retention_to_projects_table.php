<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When the owner's ATHEER access ends, their projects are read-only for a
 * week: a warning on the first day, a final warning on day five, then the
 * project is deleted on day seven. These columns remember where each project
 * stands. updated_by is the last person who changed the project row.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('atheer_projects', function (Blueprint $table) {
            $table->timestamp('access_ended_at')->nullable()->after('title_page');
            $table->timestamp('access_warned_at')->nullable()->after('access_ended_at');
            $table->timestamp('access_final_warned_at')->nullable()->after('access_warned_at');
            $table->foreignId('updated_by')->nullable()->after('access_final_warned_at')->constrained('users')->nullOnDelete();
            $table->index('access_ended_at');
        });
    }

    public function down(): void
    {
        Schema::table('atheer_projects', function (Blueprint $table) {
            $table->dropIndex(['access_ended_at']);
            $table->dropConstrainedForeignId('updated_by');
            $table->dropColumn(['access_ended_at', 'access_warned_at', 'access_final_warned_at']);
        });
    }
};
