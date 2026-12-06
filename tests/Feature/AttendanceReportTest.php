<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\SchoolSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceReportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $teacher1;

    private User $teacher2;

    protected function setUp(): void
    {
        parent::setUp();

        SchoolSetting::create([
            'school_latitude' => -6.20000000,
            'school_longitude' => 106.81666667,
            'radius_meter' => 50,
            'work_start_time' => '06:30:00',
            'late_threshold' => '07:15:00',
            'work_end_time' => '15:00:00',
        ]);

        $this->admin = User::factory()->create([
            'name' => 'Kepala Sekolah',
            'role' => 'admin',
        ]);

        $this->teacher1 = User::factory()->create([
            'nip' => '198501012010011001',
            'name' => 'Ahmad Dahlan, M.Pd.',
            'role' => 'guru',
            'is_active' => true,
        ]);

        $this->teacher2 = User::factory()->create([
            'nip' => '199002022015022002',
            'name' => 'Dewi Sartika, S.Pd.',
            'role' => 'guru',
            'is_active' => true,
        ]);
    }

    public function test_guest_cannot_access_reports_or_export(): void
    {
        $this->get(route('reports.index'))->assertRedirect(route('login'));
        $this->get(route('reports.export'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_reports_dashboard_with_stats(): void
    {
        // Catat presensi hadir untuk teacher1
        Attendance::create([
            'user_id' => $this->teacher1->id,
            'date' => now()->toDateString(),
            'check_in_time' => '06:45:00',
            'status' => 'hadir',
            'confidence_score' => 0.95,
        ]);

        // Catat presensi terlambat untuk teacher2
        Attendance::create([
            'user_id' => $this->teacher2->id,
            'date' => now()->toDateString(),
            'check_in_time' => '07:35:00',
            'status' => 'terlambat',
            'confidence_score' => 0.88,
        ]);

        $response = $this->actingAs($this->admin)->get(route('reports.index'));

        $response->assertOk();
        $response->assertSee('Dashboard Pemantauan Presensi');
        $response->assertSee('Ahmad Dahlan, M.Pd.');
        $response->assertSee('Dewi Sartika, S.Pd.');
        $response->assertSee('Hadir Tepat Waktu');
        $response->assertSee('Terlambat');
    }

    public function test_interactive_filters_by_status_and_search_query(): void
    {
        Attendance::create([
            'user_id' => $this->teacher1->id,
            'date' => now()->toDateString(),
            'check_in_time' => '06:45:00',
            'status' => 'hadir',
        ]);

        Attendance::create([
            'user_id' => $this->teacher2->id,
            'date' => now()->toDateString(),
            'check_in_time' => '07:35:00',
            'status' => 'terlambat',
        ]);

        // 1. Filter status = terlambat
        $response = $this->actingAs($this->admin)->get(route('reports.index', ['status' => 'terlambat']));
        $response->assertOk();
        $response->assertSee('Dewi Sartika, S.Pd.');
        $response->assertDontSee('Ahmad Dahlan, M.Pd.');

        // 2. Filter search nama = Ahmad
        $response = $this->actingAs($this->admin)->get(route('reports.index', ['search' => 'Ahmad']));
        $response->assertOk();
        $response->assertSee('Ahmad Dahlan, M.Pd.');
        $response->assertDontSee('Dewi Sartika, S.Pd.');

        // 3. Filter search NIP teacher2
        $response = $this->actingAs($this->admin)->get(route('reports.index', ['search' => '199002022015022002']));
        $response->assertOk();
        $response->assertSee('Dewi Sartika, S.Pd.');
        $response->assertDontSee('Ahmad Dahlan, M.Pd.');
    }

    public function test_export_csv_streams_proper_data(): void
    {
        Attendance::create([
            'user_id' => $this->teacher1->id,
            'date' => '2026-10-12',
            'check_in_time' => '06:45:00',
            'check_out_time' => '15:10:00',
            'status' => 'hadir',
            'confidence_score' => 0.95,
            'latitude' => -6.20000000,
            'longitude' => 106.81666667,
        ]);

        $response = $this->actingAs($this->admin)->get(route('reports.export'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('attachment; filename="rekap_presensi_guru_', (string) $response->headers->get('Content-Disposition'));

        // Cek isi stream CSV
        $content = $response->streamedContent();
        $this->assertStringContainsString('Durasi Kerja (menit)', $content);
        $this->assertStringContainsString('Ahmad Dahlan, M.Pd.', $content);
        $this->assertStringContainsString('198501012010011001', $content);
        $this->assertStringContainsString('06:45:00', $content);
        $this->assertStringContainsString('15:10:00', $content);
        $this->assertStringContainsString('Hadir', $content);
    }

    public function test_today_stats_exclude_non_guru_and_render_missing_distance_safely(): void
    {
        Attendance::create([
            'user_id' => $this->admin->id,
            'date' => now()->toDateString(),
            'check_in_time' => '06:35:00',
            'status' => 'hadir',
            'confidence_score' => 0.94,
            'distance_metric' => null,
        ]);

        Attendance::create([
            'user_id' => $this->teacher1->id,
            'date' => now()->toDateString(),
            'check_in_time' => '06:45:00',
            'status' => 'hadir',
        ]);

        $response = $this->actingAs($this->admin)->get(route('reports.index'));

        $response->assertOk();
        $response->assertViewHas('stats', [
            'total_teachers' => 2,
            'hadir' => 1,
            'terlambat' => 0,
            'izin' => 0,
            'alpa' => 1,
        ]);
        $response->assertSee('Dist: -');
        $response->assertDontSee('Dist: 0.00');
    }

    public function test_export_csv_sanitizes_formula_prefixes(): void
    {
        $guru = User::factory()->create([
            'name' => '=SUM(1,1)',
            'role' => 'guru',
        ]);

        Attendance::create([
            'user_id' => $guru->id,
            'date' => '2026-10-12',
            'check_in_time' => '06:45:00',
            'status' => 'hadir',
            'notes' => '+cmd',
        ]);

        $response = $this->actingAs($this->admin)->get(route('reports.export'));
        $content = $response->streamedContent();

        $this->assertStringContainsString("'=SUM(1,1)", $content);
        $this->assertStringContainsString("'+cmd", $content);
    }
}
