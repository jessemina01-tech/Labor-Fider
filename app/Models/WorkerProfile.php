<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkerProfile extends Model
{
    public const AVAILABILITY = ['available', 'busy', 'unavailable'];

    protected $fillable = ['user_id', 'phone', 'address', 'location', 'description', 'experience', 'availability'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'worker_skills', 'worker_id', 'skill_id');
    }

    public function jobRequests(): HasMany
    {
        return $this->hasMany(JobRequest::class, 'worker_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'worker_id');
    }

    // ---- Query scopes used by the worker directory ----------------------
    /** Adds reviews_avg_rating and reviews_count columns. */
    public function scopeWithRatings(Builder $q): Builder
    {
        return $q->withAvg('reviews', 'rating')->withCount('reviews');
    }

    public function scopeSearchName(Builder $q, ?string $term): Builder
    {
        if (! $term) return $q;
        $like = '%'.addcslashes($term, '%_\\').'%';
        return $q->whereHas('user', fn (Builder $u) => $u->where('name', 'ilike', $like));
    }

    public function scopeWithSkill(Builder $q, $skillId): Builder
    {
        return $skillId ? $q->whereHas('skills', fn (Builder $s) => $s->where('skills.id', $skillId)) : $q;
    }

    public function scopeInLocation(Builder $q, ?string $location): Builder
    {
        if (! $location) return $q;
        $like = '%'.addcslashes($location, '%_\\').'%';
        return $q->where('location', 'ilike', $like);
    }

    public function scopeWithAvailability(Builder $q, ?string $availability): Builder
    {
        return in_array($availability, self::AVAILABILITY, true) ? $q->where('availability', $availability) : $q;
    }

    /** Uses the PostgreSQL function public.worker_avg_rating() (see database/sql). */
    public function scopeMinRating(Builder $q, $min): Builder
    {
        return $min ? $q->whereRaw('public.worker_avg_rating(worker_profiles.id) >= ?', [(float) $min]) : $q;
    }

    /** How many 5, 4, 3, 2 and 1 star reviews: [5 => n, 4 => n, ...] (zeros included). */
    public function ratingDistribution(): array
    {
        $counts = $this->reviews()->selectRaw('rating, count(*) as total')->groupBy('rating')->pluck('total', 'rating');

        return collect([5, 4, 3, 2, 1])->mapWithKeys(fn ($star) => [$star => (int) ($counts[$star] ?? 0)])->all();
    }
}
