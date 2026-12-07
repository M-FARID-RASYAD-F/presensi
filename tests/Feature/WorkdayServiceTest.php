<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Holiday;
use App\Models\SchoolSetting;
use App\Services\WorkdayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class WorkdayServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_workdays_between_skips_weekends_and_holidays(): void
    {
        SchoolSetting::factory()->create(['work_days' => [1, 2, 3, 4, 5]]);
        Holiday::factory()->national()->create(['date' => '2026-10-14', 'name' => 'Libur Contoh']);

        $workdays = app(WorkdayService::class)->workdaysBetween(
            Carbon::parse('2026-10-09'),
            Carbon::parse('2026-10-15'),
        );

        $this->assertSame(['2026-10-09', '2026-10-12', '2026-10-13', '2026-10-15'], $workdays);
    }

    public function test_workdays_between_follows_the_configured_work_days(): void
    {
        SchoolSetting::factory()->create(['work_days' => [1, 2, 3, 4, 5, 6]]);

        $workdays = app(WorkdayService::class)->workdaysBetween(
            Carbon::parse('2026-10-16'),
            Carbon::parse('2026-10-19'),
        );

        $this->assertSame(['2026-10-16', '2026-10-17', '2026-10-19'], $workdays);
    }

    public function test_workdays_between_is_empty_when_the_range_is_reversed(): void
    {
        $workdays = app(WorkdayService::class)->workdaysBetween(
            Carbon::parse('2026-10-15'),
            Carbon::parse('2026-10-12'),
        );

        $this->assertSame([], $workdays);
    }
}
