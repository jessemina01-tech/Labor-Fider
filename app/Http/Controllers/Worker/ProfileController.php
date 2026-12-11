<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Models\Skill;
use App\Models\WorkerProfile;
use App\Support\WorkerProfileService;
use Illuminate\Http\Request;

/** A worker creates / updates their OWN profile, skills, location and availability. */
class ProfileController extends Controller
{
    /** LinkedIn-style view of the worker's whole profile (everything the worker entered). */
    public function show(Request $request)
    {
        $user = $request->user();
        $profile = $user->workerProfile;
        if (! $profile) {
            return redirect()->route('worker.profile.edit')->with('error', __('Please complete your worker profile first.'));
        }
        $profile->load('skills');

        // Profile strength: what is still missing?
        $checks = [
            'Profile photo' => $user->hasPhoto(),
            'Phone number' => filled($profile->phone),
            'Address' => filled($profile->address),
            'About / description' => filled($profile->description),
            'At least one skill' => $profile->skills->isNotEmpty(),
            'Years of experience' => (int) $profile->experience > 0,
        ];

        return view('worker.profile-show', [
            'user' => $user,
            'profile' => $profile,
            'checks' => $checks,
            'strength' => (int) round(count(array_filter($checks)) / count($checks) * 100),
            'avg' => $profile->reviews()->avg('rating'),
            'reviewCount' => $profile->reviews()->count(),
            'completed' => $profile->jobRequests()->where('status', 'completed')->count(),
            'pending' => $profile->jobRequests()->where('status', 'pending')->count(),
            'latestReviews' => $profile->reviews()->with('customer')->latest()->limit(3)->get(),
        ]);
    }

    public function edit(Request $request)
    {
        $profile = $request->user()->workerProfile ?? new WorkerProfile(['availability' => 'available', 'experience' => 0]);

        return view('worker.profile', [
            'profile' => $profile,
            'skills' => Skill::orderBy('skill_name')->get(),
            'selected' => $profile->exists ? $profile->skills()->pluck('skills.id')->all() : [],
            'action' => route('worker.profile.update'),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate(WorkerProfileService::rules());

        // Profile is created on the fly for workers that don't have one yet (edge case).
        $profile = $request->user()->workerProfile
            ?? WorkerProfile::create(['user_id' => $request->user()->id, 'location' => $data['location']]);

        WorkerProfileService::save($profile, $data);

        return redirect()->route('worker.profile.show')->with('success', __('Profile updated.'));
    }
}
