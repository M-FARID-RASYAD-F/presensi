<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->time('check_in_time')->nullable()->change();
            $table->unsignedSmallInteger('late_minutes')->default(0)->after('status');
            $table->unsignedSmallInteger('work_duration_minutes')->nullable()->after('late_minutes');
            $table->unsignedSmallInteger('early_leave_minutes')->default(0)->after('work_duration_minutes');
            $table->string('check_in_source', 20)->default('face')->after('early_leave_minutes');
            $table->string('check_out_source', 20)->nullable()->after('check_in_source');
            $table->boolean('liveness_passed')->default(false)->after('check_out_source');
            $table->string('ip_address', 45)->nullable()->after('liveness_passed');
            $table->text('user_agent')->nullable()->after('ip_address');
        });

        $this->mergeDuplicateAttendances();

        Schema::table('attendances', function (Blueprint $table) {
            $table->unique(['user_id', 'date']);
            $table->index(['date', 'status']);
        });
    }

    /**
     * Merge duplicate daily attendance rows before enforcing the unique index.
     *
     * Keeps the earliest check-in and the latest check-out for each user/day.
     */
    protected function mergeDuplicateAttendances(): void
    {
        $duplicates = DB::table('attendances')
            ->select('user_id', 'date')
            ->groupBy('user_id', 'date')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $duplicate) {
            $records = DB::table('attendances')
                ->where('user_id', $duplicate->user_id)
                ->whereDate('date', $duplicate->date)
                ->orderBy('id')
                ->get();

            $keep = $records->first();
            $checkInTimes = $records->pluck('check_in_time')->filter()->sort();
            $checkOutTimes = $records->pluck('check_out_time')->filter()->sort();

            DB::table('attendances')
                ->where('id', $keep->id)
                ->update([
                    'check_in_time' => $checkInTimes->first(),
                    'check_out_time' => $checkOutTimes->last(),
                    'updated_at' => now(),
                ]);

            DB::table('attendances')
                ->whereIn('id', $records->skip(1)->pluck('id'))
                ->delete();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'date']);
            $table->dropIndex(['date', 'status']);
            $table->dropColumn([
                'late_minutes',
                'work_duration_minutes',
                'early_leave_minutes',
                'check_in_source',
                'check_out_source',
                'liveness_passed',
                'ip_address',
                'user_agent',
            ]);
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->time('check_in_time')->nullable(false)->change();
        });
    }
};
