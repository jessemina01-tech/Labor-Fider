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

        return redirect()->route('worker.profile.edit')->with('success', 'Profile updated.');
    }
}
