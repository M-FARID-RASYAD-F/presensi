<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceRecordRequest;
use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\SchoolSetting;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\AuditLogger;
use App\Services\FaceVerificationService;
use App\Services\GeolocationService;
use App\Services\WorkdayService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class AttendanceController extends Controller
{
    /**
     * Tampilkan antarmuka pemindai presensi wajah (Scan Attendance).
     */
    public function scan(Request $request, WorkdayService $workdayService): View
    {
        /** @var User $user */
        $user = $request->user();
        $faceProfile = $user->faceProfile;
        $setting = SchoolSetting::current();
        $today = now();

        $todayAttendance = Attendance::query()
            ->where('user_id', $user->id)
            ->whereDate('date', $today->toDateString())
            ->first();

        $todayHoliday = Holiday::query()
            ->onDate($today->toDateString())
            ->first();

        return view('attendance.scan', [
            'user' => $user,
            'faceDescriptor' => $faceProfile?->face_descriptor,
            'hasFaceProfile' => $faceProfile !== null && ! empty($faceProfile->face_descriptor),
            'isFaceApproved' => $faceProfile?->isApproved() ?? false,
            'todayAttendance' => $todayAttendance,
            'schoolSetting' => $setting,
            'todayHoliday' => $todayHoliday,
            'isWorkday' => $workdayService->isWorkday($today),
        ]);
    }

    /**
     * Mencatat transaksi presensi (Check-in atau Check-out) guru.
     */
    public function record(
        AttendanceRecordRequest $request,
        GeolocationService $geoService,
        FaceVerificationService $faceVerification,
        AttendanceService $attendanceService,
        WorkdayService $workdayService,
        AuditLogger $auditLogger,
    ): JsonResponse {
        /** @var User $authUser */
        $authUser = $request->user();

        // Dukungan mode perorangan atau tablet kios yang dioperasikan admin/TU.
        $targetUserId = ($authUser->isAdmin() || $authUser->isTu()) && $request->filled('user_id')
            ? (int) $request->validated('user_id')
            : $authUser->id;

        /** @var User $user */
        $user = User::query()->findOrFail($targetUserId);

        if (! $user->isActive()) {
            return $this->error('USER_INACTIVE', 'Akun guru tersebut sedang dinonaktifkan.', Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        // Presensi hanya dibuka pada hari kerja yang bukan hari libur.
        $today = now();

        if (! $workdayService->isWorkday($today)) {
            $holiday = Holiday::query()->onDate($today->toDateString())->first();

            return $this->error(
                'NOT_A_WORKDAY',
                $holiday !== null
                    ? "Presensi ditutup: hari ini libur ({$holiday->name})."
                    : 'Presensi ditutup: hari ini bukan hari kerja.',
                Response::HTTP_UNPROCESSABLE_ENTITY,
                ['date' => $today->toDateString(), 'holiday' => $holiday?->name],
            );
        }

        // 1. Verifikasi ketersediaan dan status profil wajah.
        $faceProfile = $user->faceProfile;

        if ($faceProfile === null || empty($faceProfile->face_descriptor)) {
            return $this->error(
                'NO_FACE_PROFILE',
                'Profil wajah belum didaftarkan di sistem. Silakan daftarkan wajah terlebih dahulu.',
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        if (! $faceProfile->isApproved()) {
            return $this->error(
                'FACE_NOT_APPROVED',
                'Profil wajah Anda belum diverifikasi oleh Tata Usaha. Hubungi TU untuk menyelesaikan verifikasi.',
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        // 2. Validasi liveness dan skor keyakinan deteksi.
        $livenessPassed = $request->boolean('liveness_passed');

        if ($faceVerification->livenessRequired() && ! $livenessPassed) {
            return $this->error(
                'LIVENESS_FAILED',
                'Verifikasi liveness gagal. Silakan lakukan kedipan mata terlebih dahulu.',
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        $confidenceScore = (float) $request->validated('confidence_score');
        $minimumConfidence = $faceVerification->minimumConfidence();

        if ($confidenceScore < $minimumConfidence) {
            return $this->error(
                'LOW_CONFIDENCE',
                "Skor keyakinan deteksi wajah terlalu rendah ({$confidenceScore}). Minimal {$minimumConfidence}.",
                Response::HTTP_UNPROCESSABLE_ENTITY,
                ['confidence_score' => $confidenceScore, 'minimum' => $minimumConfidence],
            );
        }

        // 3. Verifikasi wajah di server menggunakan descriptor yang dikirim browser.
        /** @var list<float> $descriptor */
        $descriptor = $request->validated('face_descriptor');
        $verification = $faceVerification->verify($user, $descriptor);

        if (! $verification['matched']) {
            return $this->error(
                'FACE_MISMATCH',
                'Wajah tidak cocok dengan profil terdaftar.',
                Response::HTTP_UNPROCESSABLE_ENTITY,
                $verification,
            );
        }

        // 4. Validasi Geofencing via Rumus Haversine.
        $latitude = (float) $request->validated('latitude');
        $longitude = (float) $request->validated('longitude');

        try {
            $geoCheck = $geoService->isWithinRadius($latitude, $longitude);
        } catch (RuntimeException) {
            return $this->error(
                'SETTING_NOT_CONFIGURED',
                'Konfigurasi lokasi sekolah belum diatur. Hubungi administrator.',
                Response::HTTP_SERVICE_UNAVAILABLE,
            );
        }

        if (! $geoCheck['is_valid']) {
            return $this->error(
                'OUTSIDE_GEOFENCE',
                "Presensi ditolak. Anda berada di luar radius sekolah ({$geoCheck['distance']} m dari pusat sekolah, batas: {$geoCheck['radius_meter']} m).",
                Response::HTTP_UNPROCESSABLE_ENTITY,
                $geoCheck,
            );
        }

        // 5. Catat presensi melalui service yang transaksional.
        $result = $attendanceService->record($user, [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'confidence_score' => $confidenceScore,
            'distance_metric' => $verification['distance'],
            'liveness_passed' => $livenessPassed,
            'source' => 'face',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        if ($result['type'] === 'too_early') {
            $opensAt = $attendanceService->checkInOpensAt()?->format('H:i:s');

            return $this->error(
                'CHECK_IN_NOT_OPEN',
                "Presensi masuk baru dibuka pukul {$opensAt}.",
                Response::HTTP_UNPROCESSABLE_ENTITY,
                ['check_in_opens_at' => $opensAt],
            );
        }

        if ($result['type'] === 'on_leave') {
            return $this->error(
                'ON_LEAVE',
                'Hari ini Anda tercatat izin, sehingga presensi wajah tidak diperlukan.',
                Response::HTTP_UNPROCESSABLE_ENTITY,
                ['attendance' => $result['attendance']],
            );
        }

        if ($result['type'] === 'completed') {
            return $this->error(
                'ALREADY_COMPLETED',
                'Anda sudah menyelesaikan presensi masuk dan presensi pulang untuk hari ini.',
                Response::HTTP_UNPROCESSABLE_ENTITY,
                ['attendance' => $result['attendance']],
            );
        }

        if ($result['type'] === 'too_soon') {
            $checkInTime = (string) $result['attendance']->check_in_time;
            $availableAt = $attendanceService->earliestCheckOutAt($checkInTime)->format('H:i:s');

            return $this->error(
                'CHECK_OUT_TOO_SOON',
                "Presensi masuk Anda sudah tercatat pukul {$checkInTime}. Presensi pulang baru dapat dicatat mulai pukul {$availableAt}.",
                Response::HTTP_UNPROCESSABLE_ENTITY,
                ['attendance' => $result['attendance'], 'check_out_available_at' => $availableAt],
            );
        }

        /** @var Attendance $attendance */
        $attendance = $result['attendance'];
        $auditLogger->log('attendance.recorded', $attendance, [], $attendance->toArray());

        $type = $result['type'];
        $message = $type === 'check_out'
            ? "Presensi pulang berhasil dicatat pada pukul {$attendance->check_out_time}."
            : $this->checkInMessage($attendance);

        return response()->json([
            'success' => true,
            'type' => $type,
            'message' => $message,
            'data' => [
                'attendance' => $attendance,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'nip' => $user->nip,
                ],
                'verification' => $verification,
                'geofence' => $geoCheck,
            ],
        ], $type === 'check_in' ? Response::HTTP_CREATED : Response::HTTP_OK);
    }

    /**
     * Build a localized check-in message.
     */
    protected function checkInMessage(Attendance $attendance): string
    {
        $statusLabel = $attendance->status === 'hadir' ? 'Tepat Waktu' : 'Terlambat';

        return "Presensi masuk ({$statusLabel}) berhasil dicatat pada pukul {$attendance->check_in_time}.";
    }

    /**
     * Return a structured JSON error response.
     *
     * @param  array<string, mixed>  $data
     */
    protected function error(string $code, string $message, int $status, array $data = []): JsonResponse
    {
        return response()->json([
            'success' => false,
            'code' => $code,
            'message' => $message,
            'data' => $data,
        ], $status);
    }
}
