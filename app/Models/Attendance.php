<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Attendance extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'attendances';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'date',
        'check_in_time',
        'check_out_time',
        'status',
        'late_minutes',
        'work_duration_minutes',
        'early_leave_minutes',
        'check_in_source',
        'check_out_source',
        'liveness_passed',
        'latitude',
        'longitude',
        'confidence_score',
        'distance_metric',
        'ip_address',
        'user_agent',
        'notes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'late_minutes' => 'integer',
            'work_duration_minutes' => 'integer',
            'early_leave_minutes' => 'integer',
            'liveness_passed' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
            'confidence_score' => 'float',
            'distance_metric' => 'float',
        ];
    }

    /**
     * Store the attendance date without a time component.
     */
    protected function date(): Attribute
    {
        return Attribute::make(
            set: fn (mixed $value): string => Carbon::parse($value)->toDateString(),
        );
    }

    /**
     * Get the user associated with this attendance record.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope a query to only include attendance for today.
     */
    public function scopeToday(Builder $query): Builder
    {
        return $query->whereDate('date', now()->toDateString());
    }

    /**
     * Scope a query to only include attendance for a specific user.
     */
    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope a query by status.
     */
    public function scopeWithStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }
}
