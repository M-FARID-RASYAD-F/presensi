<?php

namespace Database\Factories;

use App\Models\TeacherFaceProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nip' => fake()->unique()->numerify('1990##########'),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => 'guru',
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the user is an administrator.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => 'admin',
        ]);
    }

    /**
     * Indicate that the user belongs to the administration staff.
     */
    public function tu(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => 'tu',
        ]);
    }

    /**
     * Indicate that the user account is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }

    /**
     * Attach an approved face profile to the user.
     */
    public function withApprovedFace(): static
    {
        return $this->has(
            TeacherFaceProfile::factory()->state([
                'face_descriptor' => array_fill(0, 128, 0.1),
            ]),
            'teacherFaceProfile',
        );
    }

    /**
     * Attach a pending face profile to the user.
     */
    public function withPendingFace(): static
    {
        return $this->has(
            TeacherFaceProfile::factory()->pending()->state([
                'face_descriptor' => array_fill(0, 128, 0.1),
            ]),
            'teacherFaceProfile',
        );
    }
}
