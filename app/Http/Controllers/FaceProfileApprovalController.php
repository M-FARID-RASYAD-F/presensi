<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\FaceProfileStatus;
use App\Http\Requests\RejectFaceProfileRequest;
use App\Models\TeacherFaceProfile;
use App\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class FaceProfileApprovalController extends Controller
{
    /**
     * Tampilkan daftar profil wajah untuk diverifikasi.
     */
    public function index(Request $request): View
    {
        $profiles = TeacherFaceProfile::query()
            ->with(['user', 'approvedBy'])
            ->when($request->query('status'), function ($query, $status) {
                $query->where('status', $status);
            })
            ->orderByDesc('enrolled_at')
            ->paginate(20)
            ->withQueryString();

        return view('face-profiles.index', [
            'profiles' => $profiles,
            'status' => $request->query('status', ''),
            'statuses' => FaceProfileStatus::cases(),
            'stats' => [
                'pending' => TeacherFaceProfile::query()->where('status', FaceProfileStatus::Pending->value)->count(),
                'approved' => TeacherFaceProfile::query()->where('status', FaceProfileStatus::Approved->value)->count(),
                'rejected' => TeacherFaceProfile::query()->where('status', FaceProfileStatus::Rejected->value)->count(),
            ],
        ]);
    }

    /**
     * Setujui profil wajah guru.
     */
    public function approve(TeacherFaceProfile $profile, AuditLogger $auditLogger): RedirectResponse
    {
        abort_if(
            $profile->user_id === auth()->id(),
            Response::HTTP_FORBIDDEN,
            'Anda tidak dapat menyetujui profil wajah Anda sendiri. Minta Tata Usaha atau administrator lain untuk memverifikasinya.',
        );

        $oldValues = $profile->toArray();

        $profile->update([
            'status' => FaceProfileStatus::Approved,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'rejection_reason' => null,
            'is_active' => true,
        ]);

        $auditLogger->log('face_profile.approved', $profile, $oldValues, [
            'status' => FaceProfileStatus::Approved->value,
            'approved_by' => auth()->id(),
        ]);

        return back()->with('status', "Profil wajah {$profile->user?->name} berhasil disetujui.");
    }

    /**
     * Tolak profil wajah guru.
     */
    public function reject(
        RejectFaceProfileRequest $request,
        TeacherFaceProfile $profile,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $oldValues = $profile->toArray();

        $profile->update([
            'status' => FaceProfileStatus::Rejected,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'rejection_reason' => $request->validated('rejection_reason'),
            'is_active' => false,
        ]);

        $auditLogger->log('face_profile.rejected', $profile, $oldValues, [
            'status' => FaceProfileStatus::Rejected->value,
            'rejection_reason' => $request->validated('rejection_reason'),
            'approved_by' => auth()->id(),
        ]);

        return back()->with('status', "Profil wajah {$profile->user?->name} ditolak.");
    }

    /**
     * Reset profil wajah agar guru melakukan pendaftaran ulang.
     */
    public function reset(TeacherFaceProfile $profile, AuditLogger $auditLogger): RedirectResponse
    {
        $userName = $profile->user?->name ?? 'guru';

        $auditLogger->log('face_profile.reset', $profile, $profile->toArray(), []);

        $profile->delete();

        return back()->with('status', "Profil wajah {$userName} berhasil direset. Guru perlu mendaftar ulang.");
    }
}
