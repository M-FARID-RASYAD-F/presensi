<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\SchoolSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_guest_is_redirected_from_dashboard(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_guru_sees_only_personal_dashboard_data(): void
    {
        $guru = User::factory()->withApprovedFace()->create(['name' => 'Budi Guru']);
        $otherGuru = User::factory()->withApprovedFace()->create(['name' => 'Guru Lain Rahasia']);

        Attendance::factory()->for($guru)->create([
            'date' => now()->toDateString(),
            'check_in_time' => '06:50:00',
            'status' => 'hadir',
        ]);

        Attendance::factory()->for($otherGuru)->create([
            'date' => now()->toDateString(),
            'check_in_time' => '07:40:00',
            'status' => 'terlambat',
        ]);

        $response = $this->actingAs($guru)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Budi Guru');
        $response->assertSee('06:50 WIB');
        $response->assertDontSee('Guru Lain Rahasia');
    }

    public function test_admin_sees_school_wide_dashboard_metrics_and_recent_rows(): void
    {
        SchoolSetting::factory()->create(['radius_meter' => 65]);
        $admin = User::factory()->admin()->create(['name' => 'Kepala Sekolah']);
        $guru = User::factory()->withApprovedFace()->create(['name' => 'Rina Pengajar']);

        Attendance::factory()->for($guru)->create([
            'date' => now()->toDateString(),
            'check_in_time' => '06:42:00',
            'status' => 'hadir',
            'confidence_score' => 0.94,
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Kepala Sekolah');
        $response->assertSee('Rina Pengajar');
        $response->assertSee('GPS Radius 65m');
        $response->assertSee('Tren Kehadiran 8 Bulan');
    }

    public function test_dashboard_json_endpoint_supports_period_switching_and_fallback(): void
    {
        $admin = User::factory()->admin()->create();
        $guru = User::factory()->withApprovedFace()->create();

        Attendance::factory()->for($guru)->create([
            'date' => now()->toDateString(),
            'check_in_time' => '06:48:00',
            'status' => 'hadir',
        ]);

        $weekResponse = $this->actingAs($admin)->getJson(route('dashboard', ['period' => 'week']));
        $weekResponse->assertOk()
            ->assertJson([
                'success' => true,
                'period' => 'week',
                'period_label' => 'Ringkasan Minggu Ini',
            ])
            ->assertJsonStructure([
                'stats' => ['hadir', 'terlambat', 'alpa', 'izin', 'hadir_pct'],
                'gauge' => ['rate', 'present_count', 'target_count'],
                'monthly_series',
            ]);

        $fallbackResponse = $this->actingAs($admin)->getJson(route('dashboard', ['period' => 'invalid-period']));
        $fallbackResponse->assertOk()
            ->assertJson([
                'success' => true,
                'period' => 'month',
                'period_label' => 'Ringkasan Bulan Ini',
            ]);
    }

    public function test_dashboard_alpa_counts_missed_workdays_in_the_period(): void
    {
        Carbon::setTestNow('2026-10-14 10:00:00');

        $admin = User::factory()->admin()->create();
        $present = User::factory()->withApprovedFace()->create(['created_at' => '2026-09-01 00:00:00']);
        $absent = User::factory()->withApprovedFace()->create(['created_at' => '2026-09-01 00:00:00']);

        foreach (['2026-10-12', '2026-10-13', '2026-10-14'] as $day) {
            Attendance::factory()->for($present)->create(['date' => $day, 'status' => 'hadir']);
        }

        Attendance::factory()->for($absent)->create(['date' => '2026-10-12', 'status' => 'hadir']);

        $response = $this->actingAs($admin)->getJson(route('dashboard', ['period' => 'week']));

        $response->assertOk()
            ->assertJsonPath('stats.alpa', 2)
            ->assertJsonPath('stats.hadir', 4)
            ->assertJsonPath('stats.hadir_pct', 67)
            ->assertJsonPath('stats.alpa_pct', 33);
    }

    public function test_dashboard_alpa_is_zero_on_a_sunday_when_every_teacher_attended_every_workday(): void
    {
        Carbon::setTestNow('2026-10-11 10:00:00');

        $admin = User::factory()->admin()->create();
        $guru = User::factory()->withApprovedFace()->create(['created_at' => '2026-09-01 00:00:00']);

        foreach (['2026-10-01', '2026-10-02', '2026-10-05', '2026-10-06', '2026-10-07', '2026-10-08', '2026-10-09'] as $day) {
            Attendance::factory()->for($guru)->create(['date' => $day, 'status' => 'hadir']);
        }

        $response = $this->actingAs($admin)->getJson(route('dashboard', ['period' => 'month']));

        $response->assertOk()
            ->assertJsonPath('stats.alpa', 0)
            ->assertJsonPath('stats.hadir', 7);
    }

    public function test_guru_dashboard_counts_own_missed_workdays_as_alpa(): void
    {
        Carbon::setTestNow('2026-10-14 10:00:00');

        $guru = User::factory()->withApprovedFace()->create(['created_at' => '2026-09-01 00:00:00']);

        Attendance::factory()->for($guru)->create(['date' => '2026-10-12', 'status' => 'hadir']);

        $response = $this->actingAs($guru)->getJson(route('dashboard', ['period' => 'week']));

        $response->assertOk()
            ->assertJsonPath('stats.alpa', 2)
            ->assertJsonPath('stats.hadir', 1);
    }
}
