<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\FaceProfileStatus;
use App\Http\Requests\FaceEnrollmentRequest;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\FaceVerificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class FaceProfileController extends Controller
{
    /**
     * Menampilkan antarmuka pendaftaran biometrik wajah guru.
     */
    public function create(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $faceProfile = $user->faceProfile;

        return view('profile.enroll-face', [
            'user' => $user,
            'faceProfile' => $faceProfile,
            'isEnrolled' => $faceProfile !== null && ! empty($faceProfile->face_descriptor),
            'isApproved' => $faceProfile?->isApproved() ?? false,
            'status' => $faceProfile?->status ?? FaceProfileStatus::Pending,
            'rejectionReason' => $faceProfile?->rejection_reason,
        ]);
    }

    /**
     * Menyimpan atau memperbarui vektor embedding wajah biometrik 128 dimensi.
     */
    public function store(
        FaceEnrollmentRequest $request,
        AuditLogger $auditLogger,
        FaceVerificationService $faceVerification,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        /** @var array<int, float> $descriptor */
        $descriptor = $request->validated('face_descriptor');

        // Satu wajah hanya boleh terdaftar pada satu akun, agar presensi tidak bisa dititipkan.
        $matchingProfile = $faceVerification->findMatchingProfile($user, $descriptor);

        if ($matchingProfile !== null) {
            $auditLogger->log('face_profile.duplicate_rejected', $user, [], [
                'matched_user_id' => $matchingProfile->user_id,
            ]);

            throw ValidationException::withMessages([
                'face_descriptor' => 'Wajah ini sudah terdaftar pada akun lain. Hubungi Tata Usaha jika Anda merasa ini keliru.',
            ]);
        }

        // Administrator otomatis disetujui agar tidak terjadi bootstrap lock.
        $status = $user->isAdmin() ? FaceProfileStatus::Approved : FaceProfileStatus::Pending;

        $profile = $user->teacherFaceProfile()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'face_descriptor' => $descriptor,
                'status' => $status,
                'approved_by' => $user->isAdmin() ? $user->id : null,
                'approved_at' => $user->isAdmin() ? now() : null,
                'rejection_reason' => null,
                'enrolled_at' => now(),
                'is_active' => true,
            ]
        );

        $auditLogger->log('face_profile.submitted', $profile, [], [
            'user_id' => $user->id,
            'status' => $status->value,
        ]);

        $message = $status === FaceProfileStatus::Approved
            ? 'Profil wajah biometrik berhasil disimpan dan langsung aktif.'
            : 'Profil wajah berhasil dikirim. Menunggu verifikasi Tata Usaha sebelum dapat digunakan untuk presensi.';

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => [
                'user_id' => $user->id,
                'name' => $user->name,
                'status' => $status->value,
                'status_label' => $status->label(),
                'enrolled_at' => $profile->enrolled_at?->toIso8601String(),
                'is_active' => $profile->is_active,
                'is_approved' => $profile->isApproved(),
            ],
        ], Response::HTTP_CREATED);
    }
}
