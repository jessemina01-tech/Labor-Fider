<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    protected $fillable = ['job_request_id', 'customer_id', 'worker_id', 'rating', 'comment'];

    public function jobRequest(): BelongsTo { return $this->belongsTo(JobRequest::class); }
    public function customer(): BelongsTo { return $this->belongsTo(User::class, 'customer_id'); }
    public function worker(): BelongsTo { return $this->belongsTo(WorkerProfile::class, 'worker_id'); }
}
