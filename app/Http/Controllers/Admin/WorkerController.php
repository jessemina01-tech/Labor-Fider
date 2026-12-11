<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Skill;
use App\Models\WorkerProfile;
use App\Support\WorkerProfileService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;

/** Admin: manage worker profiles (list, edit, delete). */
class WorkerController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->query('q');
        $workers = WorkerProfile::with(['user', 'skills'])->withRatings()
            ->searchName($q)->orderBy('id')->paginate(15)->withQueryString();

        return view('admin.workers.index', compact('workers', 'q'));
    }

    public function edit(WorkerProfile $worker)
    {
        return view('worker.profile', [
            'profile' => $worker->load('user'),
            'skills' => Skill::orderBy('skill_name')->get(),
            'selected' => $worker->skills()->pluck('skills.id')->all(),
            'action' => route('admin.workers.update', $worker),
            'adminMode' => true,
        ]);
    }

    public function update(Request $request, WorkerProfile $worker)
    {
        WorkerProfileService::save($worker, $request->validate(WorkerProfileService::rules()));

        return redirect()->route('admin.workers.index')->with('success', __('Worker profile updated.'));
    }

    public function destroy(WorkerProfile $worker)
    {
        try {
            $worker->delete();
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? '') === '23503') {
                return back()->with('error', __('This worker has job history and cannot be deleted. Deactivate the account instead.'));
            }
            throw $e;
        }

        return redirect()->route('admin.workers.index')->with('success', __('Worker profile deleted.'));
    }
}
