<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\User;
use Carbon\CarbonInterface;

class AbsenceCalculator
{
    public function __construct(protected WorkdayService $workdayService) {}

    /**
     * Count the working days on which an active teacher has no hadir, terlambat or izin record.
     *
     * Days before a teacher's account was created are not expected, and days off
     * (non-working days and holidays) are never counted. Pass a teacher to count
     * only that teacher's absences.
     */
    public function countAbsences(CarbonInterface $from, CarbonInterface $to, ?User $teacher = null): int
    {
        $workdays = $this->workdayService->workdaysBetween($from, $to);

        if ($workdays === []) {
            return 0;
        }

        $teachers = User::query()
            ->where('role', 'guru')
            ->where('is_active', true)
            ->when($teacher !== null, fn ($query) => $query->whereKey($teacher?->getKey()))
            ->get(['id', 'created_at']);

        /** @var array<int, list<string>> $coveredDays */
        $coveredDays = Attendance::query()
            ->whereIn('user_id', $teachers->modelKeys())
            ->whereIn('status', [
                AttendanceStatus::Hadir->value,
                AttendanceStatus::Terlambat->value,
                AttendanceStatus::Izin->value,
            ])
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->get(['user_id', 'date'])
            ->groupBy('user_id')
            ->map(fn ($rows): array => $rows->map(fn (Attendance $row): string => $row->date->toDateString())->all())
            ->all();

        $absences = 0;

        foreach ($teachers as $teacherRow) {
            $firstExpectedDay = $teacherRow->created_at?->toDateString() ?? $from->toDateString();

            $expectedDays = array_filter(
                $workdays,
                fn (string $day): bool => $day >= $firstExpectedDay,
            );

            $absences += count(array_diff($expectedDays, $coveredDays[$teacherRow->id] ?? []));
        }

        return $absences;
    }
}
