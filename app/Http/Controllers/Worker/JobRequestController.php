<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Models\JobRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Worker inbox: view incoming requests, accept / reject, move accepted jobs forward. */
class JobRequestController extends Controller
{
    public function index(Request $request)
    {
        $profile = $request->user()->workerProfile;
        abort_unless($profile, 404, 'Create your worker profile first.');

        $status = $request->query('status');
        $requests = $profile->jobRequests()->with(['customer', 'skill', 'review'])
            ->when(in_array($status, JobRequest::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->latest()->paginate(10)->withQueryString();

        return view('worker.requests', ['requests' => $requests, 'status' => $status]);
    }

    public function update(Request $request, JobRequest $jobRequest)
    {
        $profile = $request->user()->workerProfile;
        abort_unless($profile && (int) $jobRequest->worker_id === (int) $profile->id, 403);

        $data = $request->validate(['status' => ['required', 'in:accepted,rejected,in_progress,completed']]);

        // Lock the row so two concurrent clicks cannot apply conflicting transitions.
        $changed = DB::transaction(function () use ($jobRequest, $data) {
            $job = JobRequest::whereKey($jobRequest->id)->lockForUpdate()->firstOrFail();
            if (! $job->workerCanMoveTo($data['status'])) {
                return false;
            }
            $job->update(['status' => $data['status']]);
            return true;
        });

        return $changed
            ? back()->with('success', 'Job request marked as '.str_replace('_', ' ', $data['status']).'.')
            : back()->with('error', 'That status change is not allowed for the current state of the request.');
    }
}
