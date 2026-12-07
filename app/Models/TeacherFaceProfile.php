<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FaceProfileStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherFaceProfile extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'teacher_face_profiles';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'face_descriptor',
        'status',
        'approved_by',
        'approved_at',
        'rejection_reason',
        'enrolled_at',
        'is_active',
    ];

    /**
     * The attributes that should be hidden when the model is serialized, so the
     * biometric vector never leaks into audit logs or JSON responses.
     *
     * @var list<string>
     */
    protected $hidden = [
        'face_descriptor',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'face_descriptor' => 'array',
            'status' => FaceProfileStatus::class,
            'approved_at' => 'datetime',
            'enrolled_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the user that owns the face profile.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the user who approved this face profile.
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Determine whether the profile may be used for attendance.
     */
    public function isApproved(): bool
    {
        return $this->is_active && $this->status === FaceProfileStatus::Approved;
    }

    /**
     * Determine whether the profile is waiting for verification.
     */
    public function isPending(): bool
    {
        return $this->status === FaceProfileStatus::Pending;
    }
}
