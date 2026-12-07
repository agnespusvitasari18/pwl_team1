<?php

namespace App\Models;

use App\Support\StoredFileCleanup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Application extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_REJECTED = 'rejected';

    protected static function booted(): void
    {
        static::deleting(function (self $application): void {
            StoredFileCleanup::stage(
                $application,
                resumes: [$application->resume_file],
                portfolios: [$application->portfolio_file],
            );
        });

        static::deleted(function (self $application): void {
            StoredFileCleanup::flush($application);
        });
    }

    protected $fillable = [
        'student_id',
        'post_id',
        'application_date',
        'status',
        'resume_file',
        'portfolio_file',
        'portfolio_url',
        'notes',
        'rejection_reason',
        'discipline_score',
        'skill_score',
        'attitude_score',
        'teamwork_score',
        'final_score',
        'evaluation_notes',
        'evaluated_at',
    ];

    protected function casts(): array
    {
        return [
            'application_date' => 'date',
            'discipline_score' => 'integer',
            'skill_score' => 'integer',
            'attitude_score' => 'integer',
            'teamwork_score' => 'integer',
            'final_score' => 'float',
            'evaluated_at' => 'datetime',
        ];
    }

    // ---------- Relasi ----------

    public function student(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_id');
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(InternshipPost::class, 'post_id');
    }

    // ---------- Scope ----------

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeAccepted(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACCEPTED);
    }

    public function scopeRejected(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_REJECTED);
    }

    // ---------- Helper Penilaian ----------

    public function isEvaluated(): bool
    {
        return $this->evaluated_at !== null;
    }

    public function evaluationPredicate(): ?string
    {
        if (! $this->isEvaluated() || $this->final_score === null) {
            return null;
        }

        return match (true) {
            $this->final_score >= 90 => 'Sangat Baik',
            $this->final_score >= 80 => 'Baik',
            $this->final_score >= 70 => 'Cukup',
            default => 'Perlu Pembinaan',
        };
    }
}