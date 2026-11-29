<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_CUSTOMER = 'customer';
    public const ROLE_WORKER = 'worker';
    public const ROLES = [self::ROLE_ADMIN, self::ROLE_CUSTOMER, self::ROLE_WORKER];

    /** Mass-assignment protection: only these attributes can be mass assigned. */
    protected $fillable = ['name', 'email', 'password', 'role', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    // ---- Relationships ------------------------------------------------
    /** one-to-one: a worker account has one profile */
    public function workerProfile(): HasOne
    {
        return $this->hasOne(WorkerProfile::class);
    }

    /** one-to-many: jobs requested by this customer */
    public function jobRequests(): HasMany
    {
        return $this->hasMany(JobRequest::class, 'customer_id');
    }

    /** one-to-many: reviews written by this customer */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'customer_id');
    }

    // ---- Helpers --------------------------------------------------------
    public function isAdmin(): bool { return $this->role === self::ROLE_ADMIN; }
    public function isCustomer(): bool { return $this->role === self::ROLE_CUSTOMER; }
    public function isWorker(): bool { return $this->role === self::ROLE_WORKER; }
}
