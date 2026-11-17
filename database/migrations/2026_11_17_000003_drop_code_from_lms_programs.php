<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The college names its programs (Film, Audio, …); it does not give them codes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lms_programs', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn('code');
        });
    }

    public function down(): void
    {
        Schema::table('lms_programs', function (Blueprint $table) {
            $table->string('code', 16)->nullable()->unique()->after('id');
        });
    }
};
