<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class JobRequest extends Model
{
    public const STATUSES = ['pending', 'accepted', 'rejected', 'in_progress', 'completed', 'cancelled'];

    /** Status changes a WORKER may make (current => allowed next). Admin may set any status. */
    public const WORKER_TRANSITIONS = [
        'pending' => ['accepted', 'rejected'],
        'accepted' => ['in_progress'],
        'in_progress' => ['completed'],
    ];

    protected $fillable = ['customer_id', 'worker_id', 'skill_id', 'description', 'location', 'preferred_date', 'status', 'worker_note', 'responded_at'];

    protected function casts(): array
    {
        return ['preferred_date' => 'date', 'responded_at' => 'datetime'];
    }

    public function customer(): BelongsTo { return $this->belongsTo(User::class, 'customer_id'); }
    public function worker(): BelongsTo { return $this->belongsTo(WorkerProfile::class, 'worker_id'); }
    public function skill(): BelongsTo { return $this->belongsTo(Skill::class); }
    public function review(): HasOne { return $this->hasOne(Review::class); }

    public function workerCanMoveTo(string $next): bool
    {
        return in_array($next, self::WORKER_TRANSITIONS[$this->status] ?? [], true);
    }

    /** A job can be reviewed once it is completed and has no review yet. */
    public function isReviewable(): bool
    {
        return $this->status === 'completed' && ! $this->review()->exists();
    }
}
