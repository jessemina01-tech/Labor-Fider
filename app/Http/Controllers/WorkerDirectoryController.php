<?php

namespace App\Http\Controllers;

use App\Models\Skill;
use App\Models\WorkerProfile;
use Illuminate\Http\Request;

/** Worker directory: search + filter (customers and admins). */
class WorkerDirectoryController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'skill' => ['nullable', 'integer', 'exists:skills,id'],
            'location' => ['nullable', 'string', 'max:100'],
            'availability' => ['nullable', 'in:available,busy,unavailable'],
            'min_rating' => ['nullable', 'numeric', 'between:1,5'],
        ]);

        $workers = WorkerProfile::with(['user', 'skills'])->withRatings()
            ->whereHas('user', fn ($u) => $u->where('is_active', true))   // hide deactivated accounts
            ->searchName($filters['q'] ?? null)
            ->withSkill($filters['skill'] ?? null)
            ->inLocation($filters['location'] ?? null)
            ->withAvailability($filters['availability'] ?? null)
            ->minRating($filters['min_rating'] ?? null)
            ->orderByRaw('reviews_avg_rating DESC NULLS LAST')
            ->paginate(9)->withQueryString();

        return view('workers.index', [
            'workers' => $workers,
            'skills' => Skill::orderBy('skill_name')->get(),
            'filters' => $filters,
        ]);
    }

    public function show(WorkerProfile $worker)
    {
        $worker->load(['user', 'skills'])->loadAvg('reviews', 'rating')->loadCount('reviews');

        return view('workers.show', [
            'worker' => $worker,
            'distribution' => $worker->ratingDistribution(),
            // Only the reviewer (name shortened in the view) and the comment are public.
            'reviews' => $worker->reviews()->with('customer')->latest()->paginate(6),
        ]);
    }
}
