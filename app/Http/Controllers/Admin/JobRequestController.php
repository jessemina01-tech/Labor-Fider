<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JobRequest;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Admin: view and manage every job request. */
class JobRequestController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $requests = JobRequest::with(['customer', 'worker.user', 'skill'])
            ->when(in_array($status, JobRequest::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->latest()->paginate(15)->withQueryString();

        return view('admin.requests', compact('requests', 'status'));
    }

    public function update(Request $request, JobRequest $jobRequest)
    {
        $data = $request->validate(['status' => ['required', Rule::in(JobRequest::STATUSES)]]);
        $jobRequest->update($data);

        return back()->with('success', __('Status updated.'));
    }

    public function destroy(JobRequest $jobRequest)
    {
        $jobRequest->delete();   // its review (if any) cascades

        return back()->with('success', __('Job request deleted.'));
    }
}
