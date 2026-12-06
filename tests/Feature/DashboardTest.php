<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\SchoolSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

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
}
