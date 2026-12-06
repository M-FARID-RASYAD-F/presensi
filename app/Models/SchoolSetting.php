<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SchoolSetting extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'school_settings';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'school_name',
        'school_address',
        'school_latitude',
        'school_longitude',
        'radius_meter',
        'face_match_threshold',
        'min_confidence_score',
        'require_liveness',
        'work_start_time',
        'late_threshold',
        'work_end_time',
        'work_days',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'school_latitude' => 'float',
            'school_longitude' => 'float',
            'radius_meter' => 'integer',
            'face_match_threshold' => 'float',
            'min_confidence_score' => 'float',
            'require_liveness' => 'boolean',
            'work_days' => 'array',
        ];
    }

    /**
     * Retrieve the current active school setting configuration.
     */
    public static function current(): ?self
    {
        return static::query()->first();
    }

    /**
     * Get configured working days as ISO day numbers.
     *
     * @return list<int>
     */
    public function workDayNumbers(): array
    {
        $days = $this->work_days ?? [1, 2, 3, 4, 5];

        return array_values(array_map('intval', $days));
    }

    /**
     * Get the configured face match threshold.
     */
    public function faceMatchThreshold(): float
    {
        return (float) ($this->face_match_threshold ?? 0.55);
    }

    /**
     * Get the configured minimum detection confidence score.
     */
    public function minConfidenceScore(): float
    {
        return (float) ($this->min_confidence_score ?? 0.85);
    }
}
