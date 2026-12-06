<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\FaceProfileStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaceEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_face_enrollment_page(): void
    {
        $response = $this->get(route('profile.enroll-face'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_face_enrollment_page(): void
    {
        $user = User::factory()->create([
            'role' => 'guru',
        ]);

        $response = $this->actingAs($user)->get(route('profile.enroll-face'));

        $response->assertOk();
        $response->assertSee('Pendaftaran Biometrik Wajah');
        $response->assertSee($user->name);
        $response->assertSee('Belum Didaftarkan');
    }

    public function test_pending_profile_is_shown_as_waiting_for_verification(): void
    {
        $user = User::factory()->withPendingFace()->create(['role' => 'guru']);

        $response = $this->actingAs($user)->get(route('profile.enroll-face'));

        $response->assertOk();
        $response->assertSee('Menunggu Verifikasi TU');
        $response->assertSee('Menunggu verifikasi Tata Usaha');
    }

    public function test_guest_cannot_store_face_profile(): void
    {
        $response = $this->postJson(route('profile.enroll-face.store'), [
            'face_descriptor' => array_fill(0, 128, 0.1),
        ]);

        $response->assertUnauthorized();
    }

    public function test_validation_fails_if_descriptor_is_missing_or_not_128_floats(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson(route('profile.enroll-face.store'), []);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['face_descriptor']);

        $response = $this->actingAs($user)->postJson(route('profile.enroll-face.store'), [
            'face_descriptor' => [0.1, 0.2, 0.3],
        ]);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['face_descriptor']);

        $invalidElements = array_fill(0, 128, 'not-a-number');
        $response = $this->actingAs($user)->postJson(route('profile.enroll-face.store'), [
            'face_descriptor' => $invalidElements,
        ]);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['face_descriptor.0']);
    }

    public function test_guru_enrollment_is_stored_as_pending(): void
    {
        $user = User::factory()->create([
            'role' => 'guru',
        ]);

        $validDescriptor = array_map(fn ($i) => round(sin($i), 6), range(1, 128));

        $response = $this->actingAs($user)->postJson(route('profile.enroll-face.store'), [
            'face_descriptor' => $validDescriptor,
        ]);

        $response->assertCreated()
            ->assertJson([
                'success' => true,
                'data' => [
                    'user_id' => $user->id,
                    'name' => $user->name,
                    'status' => FaceProfileStatus::Pending->value,
                    'is_active' => true,
                    'is_approved' => false,
                ],
            ]);

        $this->assertDatabaseHas('teacher_face_profiles', [
            'user_id' => $user->id,
            'status' => FaceProfileStatus::Pending->value,
            'approved_by' => null,
            'is_active' => true,
        ]);

        $user->refresh();
        $this->assertCount(128, $user->teacherFaceProfile->face_descriptor);
        $this->assertEquals($validDescriptor, $user->teacherFaceProfile->face_descriptor);
        $this->assertFalse($user->isFaceApproved());
    }

    public function test_admin_enrollment_is_auto_approved(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->postJson(route('profile.enroll-face.store'), [
            'face_descriptor' => array_fill(0, 128, 0.25),
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', FaceProfileStatus::Approved->value)
            ->assertJsonPath('data.is_approved', true);

        $this->assertDatabaseHas('teacher_face_profiles', [
            'user_id' => $admin->id,
            'status' => FaceProfileStatus::Approved->value,
            'approved_by' => $admin->id,
            'is_active' => true,
        ]);
    }

    public function test_re_enrollment_replaces_existing_profile_and_returns_to_pending(): void
    {
        $user = User::factory()->withApprovedFace()->create(['role' => 'guru']);

        $updatedDescriptor = array_fill(0, 128, 0.555555);

        $response = $this->actingAs($user)->postJson(route('profile.enroll-face.store'), [
            'face_descriptor' => $updatedDescriptor,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', FaceProfileStatus::Pending->value);

        $this->assertDatabaseCount('teacher_face_profiles', 1);

        $user->refresh();
        $this->assertEquals($updatedDescriptor, $user->teacherFaceProfile->face_descriptor);
        $this->assertFalse($user->teacherFaceProfile->isApproved());
    }
}
