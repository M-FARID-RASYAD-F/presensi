<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\SchoolSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolSetting>
 */
class SchoolSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_name' => fake()->company().' School',
            'school_address' => fake()->address(),
            'school_latitude' => -6.20000000,
            'school_longitude' => 106.81666667,
            'radius_meter' => 50,
            'face_match_threshold' => 0.550,
            'min_confidence_score' => 0.850,
            'require_liveness' => true,
            'work_start_time' => '06:30:00',
            'late_threshold' => '07:15:00',
            'work_end_time' => '15:00:00',
            'work_days' => [1, 2, 3, 4, 5],
        ];
    }
}
