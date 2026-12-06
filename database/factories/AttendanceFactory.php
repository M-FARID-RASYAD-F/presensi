<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attendance>
 */
class AttendanceFactory extends Factory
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
            'date' => now()->toDateString(),
            'check_in_time' => '06:45:00',
            'check_out_time' => null,
            'status' => 'hadir',
            'late_minutes' => 0,
            'work_duration_minutes' => null,
            'early_leave_minutes' => 0,
            'check_in_source' => 'face',
            'check_out_source' => null,
            'liveness_passed' => true,
            'latitude' => -6.20000000,
            'longitude' => 106.81666667,
            'confidence_score' => 0.96,
            'distance_metric' => 0.3100,
        ];
    }

    /**
     * Indicate that the attendance is late.
     */
    public function late(): static
    {
        return $this->state(fn (array $attributes): array => [
            'check_in_time' => '07:30:00',
            'status' => 'terlambat',
            'late_minutes' => 15,
        ]);
    }

    /**
     * Indicate that the attendance is already completed.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'check_out_time' => '15:05:00',
            'work_duration_minutes' => 500,
            'check_out_source' => 'face',
        ]);
    }

    /**
     * Indicate that the attendance is a permitted absence.
     */
    public function izin(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'izin',
            'check_in_time' => null,
            'liveness_passed' => false,
        ]);
    }
}
