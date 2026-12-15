<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;   // HasApiTokens: Laravel Sanctum API tokens

    public const ROLE_ADMIN = 'admin';
    public const ROLE_CUSTOMER = 'customer';
    public const ROLE_WORKER = 'worker';
    public const ROLES = [self::ROLE_ADMIN, self::ROLE_CUSTOMER, self::ROLE_WORKER];

    /** Mass-assignment protection: only these attributes can be mass assigned. */
    protected $fillable = ['name', 'email', 'password', 'role', 'is_active'];

    /** Mirror the database defaults so a freshly created model behaves like a reloaded one. */
    protected $attributes = [
        'role' => 'customer',
        'is_active' => true,
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'photo_updated_at' => 'datetime',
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

    /** one-to-one: the (optional) profile picture */
    public function photo(): HasOne
    {
        return $this->hasOne(UserPhoto::class);
    }

    // ---- Helpers --------------------------------------------------------
    public function isAdmin(): bool { return $this->role === self::ROLE_ADMIN; }
    public function isCustomer(): bool { return $this->role === self::ROLE_CUSTOMER; }
    public function isWorker(): bool { return $this->role === self::ROLE_WORKER; }

    // ---- Profile picture helpers ------------------------------------------
    public function hasPhoto(): bool
    {
        return $this->photo_updated_at !== null;
    }

    /** URL of the picture; ?v= changes whenever a new photo is uploaded (cache busting). */
    public function photoUrl(): ?string
    {
        return $this->hasPhoto() ? route('photos.show', $this).'?v='.$this->photo_updated_at->timestamp : null;
    }

    /** "JM" for "Jesse Mina" - shown when there is no photo. */
    public function initials(): string
    {
        $words = preg_split('/\s+/', trim($this->name)) ?: [];

        return collect($words)->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: '?';
    }

    /** "Jesse M." - what other customers see in public reviews (privacy). */
    public function shortName(): string
    {
        $words = array_values(array_filter(preg_split('/\s+/', trim($this->name)) ?: []));
        if (count($words) < 2) {
            return $words[0] ?? 'User';
        }

        return $words[0].' '.mb_strtoupper(mb_substr(end($words), 0, 1)).'.';
    }
}
