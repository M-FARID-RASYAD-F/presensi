<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('school_settings', function (Blueprint $table) {
            $table->string('school_name', 150)->nullable()->after('id');
            $table->text('school_address')->nullable()->after('school_name');
            $table->decimal('face_match_threshold', 4, 3)->default(0.550)->after('radius_meter');
            $table->decimal('min_confidence_score', 4, 3)->default(0.850)->after('face_match_threshold');
            $table->boolean('require_liveness')->default(true)->after('min_confidence_score');
            $table->json('work_days')->nullable()->after('work_end_time');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('school_settings', function (Blueprint $table) {
            $table->dropColumn([
                'school_name',
                'school_address',
                'face_match_threshold',
                'min_confidence_score',
                'require_liveness',
                'work_days',
            ]);
        });
    }
};
