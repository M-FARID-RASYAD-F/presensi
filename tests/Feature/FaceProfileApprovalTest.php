<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\FaceProfileStatus;
use App\Models\AuditLog;
use App\Models\TeacherFaceProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FaceProfileApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_tu_can_see_pending_face_profiles(): void
    {
        $tu = User::factory()->tu()->create();
        $guru = User::factory()->withPendingFace()->create(['name' => 'Guru Menunggu']);

        $response = $this->actingAs($tu)->get(route('face-profiles.index'));

        $response->assertOk();
        $response->assertSee('Guru Menunggu');
        $response->assertSee('Setujui Profil');
    }

    public function test_tu_can_approve_a_face_profile(): void
    {
        $tu = User::factory()->tu()->create();
        $profile = TeacherFaceProfile::factory()->pending()->create();

        $response = $this->actingAs($tu)->post(route('face-profiles.approve', $profile));

        $response->assertRedirect();

        $profile->refresh();
        $this->assertSame(FaceProfileStatus::Approved, $profile->status);
        $this->assertSame($tu->id, $profile->approved_by);
        $this->assertNotNull($profile->approved_at);
        $this->assertTrue($profile->isApproved());

        $this->assertDatabaseHas('audit_logs', ['event' => 'face_profile.approved']);
    }

    public function test_tu_can_reject_a_face_profile_with_reason(): void
    {
        $tu = User::factory()->tu()->create();
        $profile = TeacherFaceProfile::factory()->pending()->create();

        $response = $this->actingAs($tu)->post(route('face-profiles.reject', $profile), [
            'rejection_reason' => 'Foto wajah tidak jelas.',
        ]);

        $response->assertRedirect();

        $profile->refresh();
        $this->assertSame(FaceProfileStatus::Rejected, $profile->status);
        $this->assertSame('Foto wajah tidak jelas.', $profile->rejection_reason);
        $this->assertFalse($profile->is_active);
        $this->assertFalse($profile->isApproved());

        $this->assertDatabaseHas('audit_logs', ['event' => 'face_profile.rejected']);
    }

    public function test_rejection_requires_a_reason(): void
    {
        $tu = User::factory()->tu()->create();
        $profile = TeacherFaceProfile::factory()->pending()->create();

        $response = $this->actingAs($tu)->post(route('face-profiles.reject', $profile), []);

        $response->assertSessionHasErrors('rejection_reason');
        $this->assertSame(FaceProfileStatus::Pending, $profile->fresh()->status);
    }

    public function test_tu_can_reset_a_face_profile(): void
    {
        $tu = User::factory()->tu()->create();
        $profile = TeacherFaceProfile::factory()->create();

        $this->actingAs($tu)->delete(route('face-profiles.reset', $profile))
            ->assertRedirect();

        $this->assertDatabaseMissing('teacher_face_profiles', ['id' => $profile->id]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'face_profile.reset']);
    }

    public function test_guru_cannot_approve_or_reject_face_profiles(): void
    {
        $guru = User::factory()->withApprovedFace()->create();
        $profile = TeacherFaceProfile::factory()->pending()->create();

        $this->actingAs($guru)->get(route('face-profiles.index'))->assertForbidden();
        $this->actingAs($guru)->post(route('face-profiles.approve', $profile))->assertForbidden();
        $this->actingAs($guru)->post(route('face-profiles.reject', $profile), [
            'rejection_reason' => 'Tidak valid.',
        ])->assertForbidden();

        $this->assertSame(FaceProfileStatus::Pending, $profile->fresh()->status);
    }

    public function test_tu_cannot_approve_their_own_face_profile(): void
    {
        $tu = User::factory()->tu()->create();
        $ownProfile = TeacherFaceProfile::factory()->pending()->for($tu)->create();

        $this->actingAs($tu)->post(route('face-profiles.approve', $ownProfile))
            ->assertForbidden();

        $this->assertSame(FaceProfileStatus::Pending, $ownProfile->fresh()->status);
        $this->assertDatabaseMissing('audit_logs', ['event' => 'face_profile.approved']);
    }

    public function test_approval_audit_log_does_not_store_the_face_descriptor(): void
    {
        $tu = User::factory()->tu()->create();
        $profile = TeacherFaceProfile::factory()->pending()->create();

        $this->actingAs($tu)->post(route('face-profiles.approve', $profile));

        $oldValues = AuditLog::query()->where('event', 'face_profile.approved')->firstOrFail()->old_values;

        $this->assertSame('pending', $oldValues['status']);
        $this->assertArrayNotHasKey('face_descriptor', $oldValues);
    }

    public function test_rejection_audit_log_does_not_store_the_face_descriptor(): void
    {
        $tu = User::factory()->tu()->create();
        $profile = TeacherFaceProfile::factory()->pending()->create();

        $this->actingAs($tu)->post(route('face-profiles.reject', $profile), [
            'rejection_reason' => 'Foto wajah tidak jelas.',
        ]);

        $oldValues = AuditLog::query()->where('event', 'face_profile.rejected')->firstOrFail()->old_values;

        $this->assertSame('pending', $oldValues['status']);
        $this->assertArrayNotHasKey('face_descriptor', $oldValues);
    }

    public function test_reset_audit_log_does_not_store_the_face_descriptor(): void
    {
        $tu = User::factory()->tu()->create();
        $profile = TeacherFaceProfile::factory()->create();

        $this->actingAs($tu)->delete(route('face-profiles.reset', $profile));

        $oldValues = AuditLog::query()->where('event', 'face_profile.reset')->firstOrFail()->old_values;

        $this->assertSame('approved', $oldValues['status']);
        $this->assertArrayNotHasKey('face_descriptor', $oldValues);
    }
}
