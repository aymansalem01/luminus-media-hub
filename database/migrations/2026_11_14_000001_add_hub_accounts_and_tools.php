<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Fixed for life: decides which part of the hub the person belongs to.
            $table->string('account_type', 32)->default('short_course_student')->after('email')->index();
            $table->boolean('is_active')->default(true)->after('account_type');
            $table->timestamp('deactivated_at')->nullable()->after('is_active');
        });

        // Apps such as ATHEER and the Simulation. New apps are added as rows.
        Schema::create('tools', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name_en');
            $table->string('name_ar');
            $table->string('description_en')->nullable();
            $table->string('description_ar')->nullable();
            $table->string('url')->nullable();
            $table->string('icon', 64)->nullable();
            $table->boolean('is_for_sale')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        // Time-limited access for anyone who doesn't get a tool automatically
        // (film short-course students, buyers, manual grants).
        Schema::create('tool_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tool_id')->constrained()->cascadeOnDelete();
            $table->string('source', 32);
            $table->string('source_ref')->nullable();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['user_id', 'tool_id']);
        });

        DB::table('tools')->insert([
            [
                'code' => 'atheer', 'name_en' => 'ATHEER', 'name_ar' => 'أثير',
                'description_en' => 'Film production suite: screenplay, storyboard, floor plan, schedule, call sheet.',
                'description_ar' => 'منصة الإنتاج السينمائي: السيناريو، القصة المصوّرة، المخطط، الجدول، ورقة الاستدعاء.',
                'url' => '/atheer', 'icon' => 'clapperboard', 'is_for_sale' => true, 'is_active' => true, 'sort' => 1,
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'code' => 'filmsim', 'name_en' => 'Film Simulation', 'name_ar' => 'محاكاة التصوير',
                'description_en' => 'A virtual film set: cameras, lights and grip in your browser.',
                'description_ar' => 'موقع تصوير افتراضي: كاميرات وإضاءة ومعدات في متصفحك.',
                'url' => '/sim', 'icon' => 'video', 'is_for_sale' => true, 'is_active' => true, 'sort' => 2,
                'created_at' => now(), 'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('tool_grants');
        Schema::dropIfExists('tools');

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['account_type']);
            $table->dropColumn(['account_type', 'is_active', 'deactivated_at']);
        });
    }
};
