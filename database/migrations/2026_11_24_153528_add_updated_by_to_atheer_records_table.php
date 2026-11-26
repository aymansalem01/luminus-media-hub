<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who saved each row last. When two people edit the same project, the second
 * save still wins, but the person whose recent change was replaced is told.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('atheer_records', function (Blueprint $table) {
            $table->foreignId('updated_by')->nullable()->after('bytes')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('atheer_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('updated_by');
        });
    }
};
