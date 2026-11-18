<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A student can be withdrawn from a course and reinstated later. Withdrawn
 * students lose access but keep their work, so reinstating restores it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lms_enrollments', function (Blueprint $table) {
            $table->string('status', 16)->default('enrolled')->after('user_id');
            $table->timestamp('withdrawn_at')->nullable()->after('status');
            $table->index(['course_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('lms_enrollments', function (Blueprint $table) {
            $table->dropIndex(['course_id', 'status']);
            $table->dropColumn(['status', 'withdrawn_at']);
        });
    }
};
