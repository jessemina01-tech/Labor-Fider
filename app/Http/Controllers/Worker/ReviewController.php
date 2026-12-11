<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $profile = $request->user()->workerProfile;
        abort_unless($profile, 404, __('Create your worker profile first.'));

        return view('worker.reviews', [
            'reviews' => $profile->reviews()->with(['customer', 'jobRequest.skill'])->latest()->paginate(10),
            'avg' => $profile->reviews()->avg('rating'),
            'count' => $profile->reviews()->count(),
            'distribution' => $profile->ratingDistribution(),
        ]);
    }
}
