<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\WorkerResource;
use App\Models\WorkerProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Worker directory as JSON (same search and filters as the website). */
class WorkerController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'skill' => ['nullable', 'integer', 'exists:skills,id'],
            'location' => ['nullable', 'string', 'max:100'],
            'availability' => ['nullable', 'in:available,busy,unavailable'],
            'min_rating' => ['nullable', 'numeric', 'between:1,5'],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
        ]);

        $workers = WorkerProfile::with(['user', 'skills'])->withRatings()      // eager loading: a fixed number of queries
            ->whereHas('user', fn ($u) => $u->where('is_active', true))
            ->searchName($filters['q'] ?? null)
            ->withSkill($filters['skill'] ?? null)
            ->inLocation($filters['location'] ?? null)
            ->withAvailability($filters['availability'] ?? null)
            ->minRating($filters['min_rating'] ?? null)
            ->orderByRaw('reviews_avg_rating DESC NULLS LAST')                  // best rated first, unrated last
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 9)->withQueryString();

        return WorkerResource::collection($workers);
    }

    public function show(int $id): JsonResponse
    {
        $worker = WorkerProfile::with(['user', 'skills'])->withRatings()->findOrFail($id);
        abort_unless($worker->user?->is_active, 404);

        $reviews = $worker->reviews()->with('customer')->latest()->limit(10)->get()->map(fn ($r) => [
            'rating' => $r->rating,
            'comment' => $r->comment,
            'reviewer' => $r->customer?->shortName(),      // shortened name, like the website
            'date' => $r->created_at->toDateString(),
        ])->values();

        return response()->json([
            'data' => (new WorkerResource($worker))->resolve(),
            'rating_distribution' => $worker->ratingDistribution(),
            'reviews' => $reviews,
        ]);
    }
}
