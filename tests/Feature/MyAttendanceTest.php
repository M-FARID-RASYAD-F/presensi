<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MyAttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_sees_only_their_own_attendance_history(): void
    {
        $user = User::factory()->create(['role' => 'guru']);
        $other = User::factory()->create(['role' => 'guru']);

        Attendance::factory()->for($user)->create([
            'date' => now()->toDateString(),
            'check_in_time' => '06:45:00',
        ]);
        Attendance::factory()->for($other)->create([
            'date' => now()->toDateString(),
            'check_in_time' => '08:15:00',
        ]);

        $response = $this->actingAs($user)->get(route('attendance.history'));

        $response->assertOk();
        $response->assertSee('06:45');
        $response->assertDontSee('08:15');
    }

    public function test_history_can_be_filtered_by_date_range(): void
    {
        $user = User::factory()->create(['role' => 'guru']);
        Attendance::factory()->for($user)->create([
            'date' => '2026-01-05',
            'check_in_time' => '06:30:00',
        ]);
        Attendance::factory()->for($user)->create([
            'date' => '2026-02-05',
            'check_in_time' => '06:40:00',
        ]);

        $response = $this->actingAs($user)->get(route('attendance.history', [
            'start_date' => '2026-02-01',
            'end_date' => '2026-02-28',
        ]));

        $response->assertOk();
        $response->assertSee('06:40');
        $response->assertDontSee('06:30');
    }

    public function test_history_displays_attendance_statistics(): void
    {
        $user = User::factory()->create(['role' => 'guru']);
        Attendance::factory()->for($user)->create([
            'date' => '2026-03-02',
            'status' => 'hadir',
            'check_in_time' => '06:45:00',
        ]);
        Attendance::factory()->for($user)->late()->create([
            'date' => '2026-03-03',
            'check_in_time' => '07:30:00',
        ]);

        $response = $this->actingAs($user)->get(route('attendance.history', [
            'start_date' => '2026-03-01',
            'end_date' => '2026-03-31',
        ]));

        $response->assertOk();
        $response->assertSee('Tingkat Kehadiran');
        $response->assertSee('100%');
        $response->assertSee('Terlambat');
    }

    public function test_invalid_date_filters_fall_back_gracefully(): void
    {
        $user = User::factory()->create(['role' => 'guru']);

        $response = $this->actingAs($user)->get(route('attendance.history', [
            'start_date' => 'not-a-date',
            'end_date' => 'also-invalid',
        ]));

        $response->assertOk();
        $response->assertSee('Riwayat Presensi Saya');
    }
}
