<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\FaceProfileStatus;
use App\Models\TeacherFaceProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeacherFaceProfile>
 */
class TeacherFaceProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'face_descriptor' => array_fill(0, 128, 0.1),
            'status' => FaceProfileStatus::Approved,
            'approved_by' => null,
            'approved_at' => now(),
            'rejection_reason' => null,
            'enrolled_at' => now(),
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the profile is pending verification.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => FaceProfileStatus::Pending,
            'approved_by' => null,
            'approved_at' => null,
        ]);
    }

    /**
     * Indicate that the profile was rejected.
     */
    public function rejected(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => FaceProfileStatus::Rejected,
            'approved_at' => now(),
            'rejection_reason' => 'Foto terlalu gelap.',
            'is_active' => false,
        ]);
    }

    /**
     * Set a specific face descriptor.
     *
     * @param  list<float>  $descriptor
     */
    public function withDescriptor(array $descriptor): static
    {
        return $this->state(fn (array $attributes): array => [
            'face_descriptor' => $descriptor,
        ]);
    }
}
