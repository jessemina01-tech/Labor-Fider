<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\JobRequest;
use App\Models\WorkerProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Customer side of job requests: submit, list own, cancel pending. */
class JobRequestController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');

        return view('customer.requests', [
            'requests' => $request->user()->jobRequests()->with(['worker.user', 'skill', 'review'])
                ->when(in_array($status, JobRequest::STATUSES, true), fn ($q) => $q->where('status', $status))
                ->latest()->paginate(10)->withQueryString(),
            'status' => $status,
        ]);
    }

    /** Full details of one request, including the worker's answer. */
    public function show(Request $request, JobRequest $jobRequest)
    {
        abort_unless((int) $jobRequest->customer_id === (int) $request->user()->id, 403);

        return view('customer.request-show', ['job' => $jobRequest->load(['worker.user', 'skill', 'review'])]);
    }

    public function create(Request $request)
    {
        $worker = WorkerProfile::with(['user', 'skills'])->findOrFail($request->query('worker'));

        return view('customer.request-form', ['worker' => $worker]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'worker_id' => ['required', 'integer', 'exists:worker_profiles,id'],
            'skill_id' => ['required', 'integer', 'exists:skills,id'],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'location' => ['required', 'string', 'max:150'],
            'preferred_date' => ['required', 'date', 'after_or_equal:today'],
        ]);

        $worker = WorkerProfile::with('user')->findOrFail($data['worker_id']);

        // Business rules (edge cases): worker must be active, reachable and actually offer the skill.
        if (! $worker->user->is_active || $worker->availability === 'unavailable') {
            return back()->withInput()->with('error', __('This worker is not accepting requests right now.'));
        }
        if (! $worker->skills()->where('skills.id', $data['skill_id'])->exists()) {
            return back()->withInput()->withErrors(['skill_id' => __('This worker does not offer the selected service.')]);
        }

        JobRequest::create($data + ['customer_id' => $request->user()->id, 'status' => 'pending']);

        return redirect()->route('customer.requests.index')->with('success', __('Job request sent to :name.', ['name' => $worker->user->name]));
    }

    public function cancel(Request $request, JobRequest $jobRequest)
    {
        abort_unless((int) $jobRequest->customer_id === (int) $request->user()->id, 403);

        $cancelled = DB::transaction(function () use ($jobRequest) {
            $job = JobRequest::whereKey($jobRequest->id)->lockForUpdate()->firstOrFail();
            if ($job->status !== 'pending') {
                return false;               // worker may have accepted in the meantime
            }
            $job->update(['status' => 'cancelled']);
            return true;
        });

        return $cancelled
            ? back()->with('success', __('Job request cancelled.'))
            : back()->with('error', __('Only pending requests can be cancelled.'));
    }
}
