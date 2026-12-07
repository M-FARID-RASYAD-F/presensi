<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\SchoolSetting;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    /**
     * Minimum minutes between check-in and check-out, so that an accidental
     * double scan right after check-in is not taken as the check-out.
     */
    public const MINIMUM_MINUTES_BEFORE_CHECK_OUT = 30;

    /**
     * Record a check-in or check-out for the given user.
     *
     * The returned type is one of `check_in`, `check_out`, `completed` (today's
     * attendance is already complete), `too_soon` (the minimum interval since
     * check-in has not passed), `too_early` (check-in has not opened yet, so there
     * is no attendance row) or `on_leave` (today is already recorded as izin).
     * Nothing is recorded for the last three.
     *
     * @param  array{
     *     latitude: float|string,
     *     longitude: float|string,
     *     confidence_score?: float|string|null,
     *     distance_metric?: float|string|null,
     *     liveness_passed?: bool,
     *     source?: string,
     *     ip_address?: string|null,
     *     user_agent?: string|null
     * }  $data
     * @return array{attendance: Attendance|null, type: string}
     */
    public function record(User $user, array $data): array
    {
        return DB::transaction(function () use ($user, $data): array {
            $attendance = $this->findTodayAttendance($user);

            if ($attendance !== null && $attendance->status === AttendanceStatus::Izin->value) {
                return ['attendance' => $attendance, 'type' => 'on_leave'];
            }

            if ($attendance !== null && $attendance->check_out_time !== null) {
                return ['attendance' => $attendance, 'type' => 'completed'];
            }

            if ($attendance !== null) {
                return $this->attemptCheckOut($attendance, $data);
            }

            $checkInOpensAt = $this->checkInOpensAt();

            if ($checkInOpensAt !== null && now()->lessThan($checkInOpensAt)) {
                return ['attendance' => null, 'type' => 'too_early'];
            }

            try {
                return ['attendance' => $this->checkIn($user, $data), 'type' => 'check_in'];
            } catch (QueryException $exception) {
                if (! $this->isUniqueViolation($exception)) {
                    throw $exception;
                }

                // Another request inserted the row between our lookup and insert.
                $attendance = $this->findTodayAttendance($user);

                if ($attendance === null) {
                    throw $exception;
                }

                if ($attendance->check_out_time === null) {
                    return $this->attemptCheckOut($attendance, $data);
                }

                return ['attendance' => $attendance, 'type' => 'completed'];
            }
        });
    }

    /**
     * Get the moment today's check-in opens, which is the configured work start time.
     */
    public function checkInOpensAt(): ?CarbonInterface
    {
        $workStartTime = SchoolSetting::current()?->work_start_time;

        return $workStartTime === null
            ? null
            : Carbon::parse(now()->toDateString().' '.$workStartTime);
    }

    /**
     * Get the earliest moment today's check-out may be recorded after a check-in.
     */
    public function earliestCheckOutAt(string $checkInTime): CarbonInterface
    {
        return Carbon::parse(now()->toDateString().' '.$checkInTime)
            ->addMinutes(self::MINIMUM_MINUTES_BEFORE_CHECK_OUT);
    }

    /**
     * Calculate minutes late against the configured late threshold.
     */
    public function calculateLateMinutes(CarbonInterface $now, string $lateThreshold): int
    {
        $threshold = Carbon::parse($now->toDateString().' '.$lateThreshold);

        return max(0, (int) $threshold->diffInMinutes($now, false));
    }

    /**
     * Calculate total working minutes between check-in and check-out.
     */
    public function calculateWorkDuration(?string $checkInTime, CarbonInterface $checkOut): ?int
    {
        if ($checkInTime === null) {
            return null;
        }

        $checkIn = Carbon::parse($checkOut->toDateString().' '.$checkInTime);

        return max(0, (int) $checkIn->diffInMinutes($checkOut, false));
    }

    /**
     * Calculate minutes left before the configured work end time.
     */
    public function calculateEarlyLeave(CarbonInterface $checkOut): int
    {
        $workEndTime = SchoolSetting::current()?->work_end_time;

        if ($workEndTime === null) {
            return 0;
        }

        $workEnd = Carbon::parse($checkOut->toDateString().' '.$workEndTime);

        if ($checkOut->greaterThanOrEqualTo($workEnd)) {
            return 0;
        }

        return max(0, (int) $checkOut->diffInMinutes($workEnd, false));
    }

    /**
     * Find today's attendance row and lock it inside the transaction.
     */
    protected function findTodayAttendance(User $user): ?Attendance
    {
        return Attendance::query()
            ->where('user_id', $user->id)
            ->whereDate('date', now()->toDateString())
            ->lockForUpdate()
            ->first();
    }

    /**
     * Create today's check-in row.
     *
     * @param  array<string, mixed>  $data
     */
    protected function checkIn(User $user, array $data): Attendance
    {
        $now = now();
        $setting = SchoolSetting::current();
        $lateThreshold = $setting?->late_threshold ?? '07:15:00';
        $lateMinutes = $this->calculateLateMinutes($now, $lateThreshold);

        $status = $lateMinutes > 0
            ? AttendanceStatus::Terlambat->value
            : AttendanceStatus::Hadir->value;

        return Attendance::query()->create([
            'user_id' => $user->id,
            'date' => $now->toDateString(),
            'check_in_time' => $now->format('H:i:s'),
            'status' => $status,
            'late_minutes' => $lateMinutes,
            'early_leave_minutes' => 0,
            'check_in_source' => $data['source'] ?? 'face',
            'check_out_source' => null,
            'liveness_passed' => (bool) ($data['liveness_passed'] ?? false),
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'confidence_score' => $data['confidence_score'] ?? null,
            'distance_metric' => $data['distance_metric'] ?? null,
            'ip_address' => $data['ip_address'] ?? null,
            'user_agent' => $data['user_agent'] ?? null,
        ]);
    }

    /**
     * Record the check-out unless the minimum interval since check-in has not passed.
     *
     * @param  array<string, mixed>  $data
     * @return array{attendance: Attendance, type: string}
     */
    protected function attemptCheckOut(Attendance $attendance, array $data): array
    {
        $checkInTime = $attendance->check_in_time;

        if ($checkInTime !== null && now()->lessThan($this->earliestCheckOutAt($checkInTime))) {
            return ['attendance' => $attendance, 'type' => 'too_soon'];
        }

        return ['attendance' => $this->checkOut($attendance, $data), 'type' => 'check_out'];
    }

    /**
     * Record the check-out on an existing attendance row.
     *
     * @param  array<string, mixed>  $data
     */
    protected function checkOut(Attendance $attendance, array $data): Attendance
    {
        $now = now();

        $attendance->update([
            'check_out_time' => $now->format('H:i:s'),
            'work_duration_minutes' => $this->calculateWorkDuration($attendance->check_in_time, $now),
            'early_leave_minutes' => $this->calculateEarlyLeave($now),
            'check_out_source' => $data['source'] ?? 'face',
            'liveness_passed' => $attendance->liveness_passed || (bool) ($data['liveness_passed'] ?? false),
        ]);

        return $attendance->refresh();
    }

    /**
     * Determine whether the exception is a unique constraint violation.
     */
    protected function isUniqueViolation(QueryException $exception): bool
    {
        $sqlState = (string) $exception->getCode();

        return in_array($sqlState, ['23000', '23505'], true)
            || str_contains($exception->getMessage(), 'UNIQUE constraint failed')
            || str_contains($exception->getMessage(), 'Duplicate entry');
    }
}
