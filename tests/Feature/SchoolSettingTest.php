<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\SchoolSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchoolSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_tu_can_update_school_settings(): void
    {
        $tu = User::factory()->tu()->create();

        $response = $this->actingAs($tu)->put(route('settings.update'), $this->payload());

        $response->assertRedirect(route('settings.edit'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('school_settings', [
            'school_name' => 'SMA Negeri 1',
            'radius_meter' => 75,
            'face_match_threshold' => 0.500,
            'min_confidence_score' => 0.800,
            'require_liveness' => true,
            'work_start_time' => '06:30:00',
            'late_threshold' => '07:15:00',
            'work_end_time' => '15:00:00',
        ]);

        $setting = SchoolSetting::current();

        $this->assertSame([1, 2, 3, 4, 5], $setting->work_days);
        $this->assertTrue($setting->require_liveness);
        $this->assertDatabaseHas('audit_logs', ['event' => 'school_setting.updated']);
    }

    public function test_guru_cannot_update_school_settings(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);

        $this->actingAs($guru)->put(route('settings.update'), $this->payload())
            ->assertForbidden();

        $this->assertDatabaseCount('school_settings', 0);
    }

    public function test_radius_must_be_within_allowed_range(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->put(route('settings.update'), $this->payload([
            'radius_meter' => 5,
        ]));

        $response->assertSessionHasErrors('radius_meter');
        $this->assertDatabaseCount('school_settings', 0);
    }

    public function test_late_threshold_cannot_be_earlier_than_work_start(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->put(route('settings.update'), $this->payload([
            'late_threshold' => '06:00',
        ]));

        $response->assertSessionHasErrors('late_threshold');
    }

    public function test_work_end_time_cannot_be_earlier_than_late_threshold(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->put(route('settings.update'), $this->payload([
            'work_end_time' => '07:00',
        ]));

        $response->assertSessionHasErrors('work_end_time');
    }

    public function test_work_days_are_required(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->put(route('settings.update'), $this->payload([
            'work_days' => [],
        ]));

        $response->assertSessionHasErrors('work_days');
    }

    public function test_face_threshold_outside_range_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->put(route('settings.update'), $this->payload([
            'face_match_threshold' => 1.500,
        ]));

        $response->assertSessionHasErrors('face_match_threshold');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'school_name' => 'SMA Negeri 1',
            'school_address' => 'Jl. Pendidikan No. 1',
            'school_latitude' => -6.20000000,
            'school_longitude' => 106.81666667,
            'radius_meter' => 75,
            'face_match_threshold' => 0.500,
            'min_confidence_score' => 0.800,
            'require_liveness' => true,
            'work_start_time' => '06:30',
            'late_threshold' => '07:15',
            'work_end_time' => '15:00',
            'work_days' => [1, 2, 3, 4, 5],
        ], $overrides);
    }
}
