<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One profile picture per user (primary key = user_id). */
class UserPhoto extends Model
{
    protected $primaryKey = 'user_id';
    public $incrementing = false;
    protected $keyType = 'int';

    protected $fillable = ['user_id', 'mime', 'data', 'size_bytes'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
