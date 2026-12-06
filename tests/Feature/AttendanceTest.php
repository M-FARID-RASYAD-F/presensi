<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Holiday;
use App\Models\SchoolSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        SchoolSetting::factory()->create([
            'school_latitude' => -6.20000000,
            'school_longitude' => 106.81666667,
            'radius_meter' => 50,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_guest_cannot_access_scan_page_or_record(): void
    {
        $this->get(route('attendance.scan'))->assertRedirect(route('login'));

        $this->postJson(route('attendance.record'), $this->payload())
            ->assertUnauthorized();
    }

    public function test_authenticated_user_can_view_scan_page(): void
    {
        $user = User::factory()->create(['role' => 'guru']);

        $response = $this->actingAs($user)->get(route('attendance.scan'));

        $response->assertOk();
        $response->assertSee('Presensi Wajah Guru');
        $response->assertSee('Wajah Belum Terdaftar');
    }

    public function test_scan_page_warns_when_face_profile_is_pending(): void
    {
        $user = User::factory()->withPendingFace()->create(['role' => 'guru']);

        $response = $this->actingAs($user)->get(route('attendance.scan'));

        $response->assertOk();
        $response->assertSee('Menunggu Verifikasi Wajah');
        $response->assertSee('Profil Wajah Menunggu Verifikasi');
    }

    public function test_cannot_record_attendance_without_enrolled_face_profile(): void
    {
        $user = User::factory()->create(['role' => 'guru']);

        $response = $this->actingAs($user)->postJson(route('attendance.record'), $this->payload());

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'code' => 'NO_FACE_PROFILE',
            ]);
    }

    public function test_cannot_record_attendance_when_face_profile_is_not_approved(): void
    {
        $user = User::factory()->withPendingFace()->create(['role' => 'guru']);

        $response = $this->actingAs($user)->postJson(route('attendance.record'), $this->payload());

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'code' => 'FACE_NOT_APPROVED',
            ]);
    }

    public function test_rejects_attendance_when_liveness_fails(): void
    {
        $user = $this->userWithApprovedFace();

        $response = $this->actingAs($user)->postJson(route('attendance.record'), $this->payload([
            'liveness_passed' => false,
        ]));

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'code' => 'LIVENESS_FAILED',
            ]);
    }

    public function test_rejects_attendance_with_low_detection_confidence(): void
    {
        $user = $this->userWithApprovedFace();

        $response = $this->actingAs($user)->postJson(route('attendance.record'), $this->payload([
            'confidence_score' => 0.5000,
        ]));

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'code' => 'LOW_CONFIDENCE',
            ]);
    }

    public function test_rejects_attendance_when_face_descriptor_does_not_match(): void
    {
        $user = $this->userWithApprovedFace();

        $response = $this->actingAs($user)->postJson(route('attendance.record'), $this->payload([
            'face_descriptor' => array_fill(0, 128, 0.9),
        ]));

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'code' => 'FACE_MISMATCH',
            ]);
    }

    public function test_cannot_record_attendance_outside_geofence_radius(): void
    {
        $user = $this->userWithApprovedFace();

        $response = $this->actingAs($user)->postJson(route('attendance.record'), $this->payload([
            'latitude' => -6.20500000,
        ]));

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'code' => 'OUTSIDE_GEOFENCE',
            ])
            ->assertJsonPath('data.is_valid', false);
    }

    public function test_records_check_in_on_time_when_before_late_threshold(): void
    {
        Carbon::setTestNow('2026-10-12 06:50:00');

        $user = $this->userWithApprovedFace();

        $response = $this->actingAs($user)->postJson(route('attendance.record'), $this->payload());

        $response->assertCreated()
            ->assertJson([
                'success' => true,
                'type' => 'check_in',
                'data' => [
                    'attendance' => [
                        'status' => 'hadir',
                    ],
                ],
            ]);

        $this->assertDatabaseHas('attendances', [
            'user_id' => $user->id,
            'date' => '2026-10-12',
            'status' => 'hadir',
            'late_minutes' => 0,
        ]);
    }

    public function test_records_check_in_late_when_after_late_threshold(): void
    {
        Carbon::setTestNow('2026-10-12 07:30:00');

        $user = $this->userWithApprovedFace();

        $response = $this->actingAs($user)->postJson(route('attendance.record'), $this->payload());

        $response->assertCreated()
            ->assertJson([
                'success' => true,
                'type' => 'check_in',
                'data' => [
                    'attendance' => [
                        'status' => 'terlambat',
                        'late_minutes' => 15,
                    ],
                ],
            ]);

        $this->assertDatabaseHas('attendances', [
            'user_id' => $user->id,
            'status' => 'terlambat',
        ]);
    }

    public function test_second_submission_records_check_out_and_third_is_prevented(): void
    {
        Carbon::setTestNow('2026-10-12 06:45:00');

        $user = $this->userWithApprovedFace();

        $this->actingAs($user)->postJson(route('attendance.record'), $this->payload())
            ->assertCreated();

        Carbon::setTestNow('2026-10-12 15:30:00');

        $checkoutResponse = $this->actingAs($user)->postJson(route('attendance.record'), $this->payload());

        $checkoutResponse->assertOk()
            ->assertJson([
                'success' => true,
                'type' => 'check_out',
            ]);

        $this->assertDatabaseHas('attendances', [
            'user_id' => $user->id,
            'check_out_time' => '15:30:00',
            'work_duration_minutes' => 525,
        ]);

        $duplicateResponse = $this->actingAs($user)->postJson(route('attendance.record'), $this->payload());

        $duplicateResponse->assertStatus(422)
            ->assertJson([
                'success' => false,
                'code' => 'ALREADY_COMPLETED',
            ]);

        $this->assertDatabaseCount('attendances', 1);
    }

    public function test_guru_cannot_record_attendance_for_another_user(): void
    {
        $guru = $this->userWithApprovedFace();
        $other = $this->userWithApprovedFace();

        $this->actingAs($guru)->postJson(route('attendance.record'), $this->payload([
            'user_id' => $other->id,
        ]))->assertCreated();

        $this->assertDatabaseHas('attendances', ['user_id' => $guru->id]);
        $this->assertDatabaseMissing('attendances', ['user_id' => $other->id]);
    }

    public function test_admin_can_record_attendance_for_another_user(): void
    {
        $admin = $this->userWithApprovedFace(['role' => 'admin']);
        $guru = $this->userWithApprovedFace();

        $this->actingAs($admin)->postJson(route('attendance.record'), $this->payload([
            'user_id' => $guru->id,
        ]))->assertCreated();

        $this->assertDatabaseHas('attendances', ['user_id' => $guru->id]);
        $this->assertDatabaseMissing('attendances', ['user_id' => $admin->id]);
    }

    public function test_rate_limiting_throttle_is_enforced(): void
    {
        $user = $this->userWithApprovedFace();

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($user)->postJson(route('attendance.record'), $this->payload());
        }

        $response = $this->actingAs($user)->postJson(route('attendance.record'), $this->payload());

        $response->assertStatus(429);
    }

    public function test_scan_page_reflects_disabled_liveness_and_completed_today_state(): void
    {
        Carbon::setTestNow('2026-10-12 15:30:00');
        SchoolSetting::current()?->update(['require_liveness' => false]);

        $user = $this->userWithApprovedFace();
        $user->attendances()->create([
            'date' => '2026-10-12',
            'check_in_time' => '06:45:00',
            'check_out_time' => '15:10:00',
            'status' => 'hadir',
        ]);

        $response = $this->actingAs($user)->get(route('attendance.scan'));

        $response->assertOk();
        $response->assertSee('requireLiveness: false', false);
        $response->assertSee('isCompletedToday: true', false);
        $response->assertSee('Presensi Hari Ini Sudah Lengkap');
        $response->assertSee('Liveness Nonaktif (Opsional)');
    }

    public function test_scan_page_displays_holiday_notice_when_today_is_a_holiday(): void
    {
        Carbon::setTestNow('2026-12-25 07:00:00');
        Holiday::factory()->national()->create([
            'date' => '2026-12-25',
            'name' => 'Hari Natal',
        ]);

        $user = $this->userWithApprovedFace();

        $response = $this->actingAs($user)->get(route('attendance.scan'));

        $response->assertOk();
        $response->assertSee('Hari Natal');
    }

    public function test_inactive_user_receives_json_error_when_submitting_attendance(): void
    {
        $user = $this->userWithApprovedFace(['is_active' => false]);

        $response = $this->actingAs($user)->postJson(route('attendance.record'), $this->payload());

        $response->assertForbidden()
            ->assertJson([
                'success' => false,
                'code' => 'USER_INACTIVE',
            ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'latitude' => -6.20005000,
            'longitude' => 106.81666667,
            'face_descriptor' => array_fill(0, 128, 0.1),
            'confidence_score' => 0.9600,
            'liveness_passed' => true,
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function userWithApprovedFace(array $attributes = []): User
    {
        return User::factory()->withApprovedFace()->create(array_merge([
            'role' => 'guru',
        ], $attributes));
    }
}
