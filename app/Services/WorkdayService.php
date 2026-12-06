<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Holiday;
use App\Models\SchoolSetting;
use Carbon\CarbonInterface;

class WorkdayService
{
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
