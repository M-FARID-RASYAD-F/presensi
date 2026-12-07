<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Holiday;
use App\Models\SchoolSetting;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;

class WorkdayService
{
    /**
     * List the working days between two dates, both inclusive, as Y-m-d strings.
     *
     * @return list<string>
     */
    public function workdaysBetween(CarbonInterface $from, CarbonInterface $to): array
    {
        if ($from->toDateString() > $to->toDateString()) {
            return [];
        }

        $workDayNumbers = SchoolSetting::current()?->workDayNumbers() ?? [1, 2, 3, 4, 5];

        $holidayDates = Holiday::query()
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $to->toDateString())
            ->get(['date'])
            ->map(fn (Holiday $holiday): string => $holiday->date->toDateString())
            ->all();

        $workdays = [];

        foreach (CarbonPeriod::create($from->toDateString(), $to->toDateString()) as $day) {
            if (in_array($day->dayOfWeekIso, $workDayNumbers, true) && ! in_array($day->toDateString(), $holidayDates, true)) {
                $workdays[] = $day->toDateString();
            }
        }

        return $workdays;
    }

    /**
     * Determine whether the given date is a configured holiday.
     */
    public function isHoliday(CarbonInterface $date): bool
    {
        return Holiday::query()
            ->onDate($date->toDateString())
            ->exists();
    }

    /**
     * Determine whether the given date is a working day.
     */
    public function isWorkday(CarbonInterface $date): bool
    {
        $workDays = SchoolSetting::current()?->workDayNumbers() ?? [1, 2, 3, 4, 5];

        return in_array($date->dayOfWeekIso, $workDays, true)
            && ! $this->isHoliday($date);
    }
}
