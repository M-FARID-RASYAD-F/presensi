<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\FaceProfileStatus;
use App\Models\SchoolSetting;
use App\Models\TeacherFaceProfile;
use App\Models\User;
use InvalidArgumentException;

class FaceVerificationService
{
    /**
     * Number of values in a face-api.js face descriptor.
     */
    public const DESCRIPTOR_LENGTH = 128;

    /**
     * Calculate the Euclidean distance between two 128-dimensional descriptors.
     *
     * @param  list<int|float>  $first
     * @param  list<int|float>  $second
     */
    public function distance(array $first, array $second): float
    {
        $first = array_values($first);
        $second = array_values($second);

        if (count($first) !== self::DESCRIPTOR_LENGTH || count($second) !== self::DESCRIPTOR_LENGTH) {
            throw new InvalidArgumentException('Face descriptor must contain exactly 128 numeric values.');
        }

        $sum = 0.0;

        foreach ($first as $index => $value) {
            $difference = (float) $value - (float) $second[$index];
            $sum += $difference ** 2;
        }

        return round(sqrt($sum), 4);
    }

    /**
     * Verify a captured descriptor against the user's stored face profile.
     *
     * @param  list<int|float>  $descriptor
     * @return array{
     *     matched: bool,
     *     distance: float|null,
     *     threshold: float,
     *     reason: string|null
     * }
     */
    public function verify(User $user, array $descriptor): array
    {
        $profile = $user->faceProfile;
        $threshold = $this->threshold();

        if ($profile === null || ! is_array($profile->face_descriptor) || count($profile->face_descriptor) !== self::DESCRIPTOR_LENGTH) {
            return [
                'matched' => false,
                'distance' => null,
                'threshold' => $threshold,
                'reason' => 'NO_FACE_PROFILE',
            ];
        }

        $distance = $this->distance($descriptor, $profile->face_descriptor);

        return [
            'matched' => $distance < $threshold,
            'distance' => $distance,
            'threshold' => $threshold,
            'reason' => $distance < $threshold ? null : 'FACE_MISMATCH',
        ];
    }

    /**
     * Find the pending or approved face profile of another user that matches the descriptor.
     *
     * A match uses the same distance threshold as attendance verification, so a face
     * that could scan in as another teacher cannot be enrolled on a second account.
     *
     * @param  list<int|float>  $descriptor
     */
    public function findMatchingProfile(User $user, array $descriptor): ?TeacherFaceProfile
    {
        $threshold = $this->threshold();

        return TeacherFaceProfile::query()
            ->where('user_id', '!=', $user->id)
            ->whereIn('status', [FaceProfileStatus::Pending->value, FaceProfileStatus::Approved->value])
            ->cursor()
            ->first(fn (TeacherFaceProfile $profile): bool => is_array($profile->face_descriptor)
                && count($profile->face_descriptor) === self::DESCRIPTOR_LENGTH
                && $this->distance($descriptor, $profile->face_descriptor) < $threshold);
    }

    /**
     * Get the configured maximum face distance.
     */
    public function threshold(): float
    {
        return SchoolSetting::current()?->faceMatchThreshold() ?? 0.55;
    }

    /**
     * Get the configured minimum detector confidence score.
     */
    public function minimumConfidence(): float
    {
        return SchoolSetting::current()?->minConfidenceScore() ?? 0.85;
    }

    /**
     * Determine whether liveness detection is required.
     */
    public function livenessRequired(): bool
    {
        return SchoolSetting::current()?->require_liveness ?? true;
    }
}
