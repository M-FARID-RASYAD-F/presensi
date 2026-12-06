<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\SchoolSetting;
use App\Models\TeacherFaceProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_table_and_model_relations_and_casts(): void
    {
        $user = User::create([
            'nip' => '199001012015011001',
            'name' => 'Guru Test',
            'email' => 'guru.test@sekolah.sch.id',
            'password' => 'secret123',
            'role' => 'guru',
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'guru.test@sekolah.sch.id',
            'role' => 'guru',
        ]);
        $this->assertTrue($user->is_active);
        $this->assertTrue($user->isGuru());

        // Test TeacherFaceProfile relation & JSON cast
        $faceDescriptor = array_fill(0, 128, 0.12345);
        $profile = $user->teacherFaceProfile()->create([
            'face_descriptor' => $faceDescriptor,
            'is_active' => true,
        ]);

        $this->assertInstanceOf(TeacherFaceProfile::class, $user->faceProfile);
        $this->assertEquals($faceDescriptor, $user->faceProfile->face_descriptor);
        $this->assertTrue(is_array($user->faceProfile->face_descriptor));
        $this->assertEquals($user->id, $profile->user->id);

        // Test Attendance relation & casts
        $attendance = $user->attendances()->create([
            'date' => now()->toDateString(),
            'check_in_time' => '06:45:00',
            'status' => 'hadir',
            'latitude' => -6.20000000,
            'longitude' => 106.81666667,
            'confidence_score' => 0.95,
            'distance_metric' => 0.28,
        ]);

        $this->assertCount(1, $user->attendances);
        $this->assertEquals('hadir', $attendance->status);
        $this->assertIsFloat($attendance->latitude);
        $this->assertIsFloat($attendance->confidence_score);
        $this->assertEquals($user->id, $attendance->user->id);
    }

    public function test_school_settings_table_and_casts(): void
    {
        $setting = SchoolSetting::create([
            'school_latitude' => -6.20000000,
            'school_longitude' => 106.81666667,
            'radius_meter' => 50,
            'work_start_time' => '06:30:00',
            'late_threshold' => '07:15:00',
            'work_end_time' => '15:00:00',
        ]);

        $this->assertDatabaseHas('school_settings', [
            'radius_meter' => 50,
        ]);
        $this->assertIsFloat($setting->school_latitude);
        $this->assertIsInt($setting->radius_meter);
        $this->assertNotNull(SchoolSetting::current());
    }
}
