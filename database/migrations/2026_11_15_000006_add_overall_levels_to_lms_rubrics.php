<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lms_rubrics', function (Blueprint $table) {
            // Named bands for the total, as Brightspace exports them: [{name, range_start}]
            $table->json('overall_levels')->nullable()->after('criteria');
        });
    }

    public function down(): void
    {
        Schema::table('lms_rubrics', fn (Blueprint $table) => $table->dropColumn('overall_levels'));
    }
};
