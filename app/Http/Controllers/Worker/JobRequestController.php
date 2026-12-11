<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Models\JobRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Worker inbox: view incoming requests, accept / reject, move accepted jobs forward. */
class JobRequestController extends Controller
{
    public function index(Request $request)
    {
        $profile = $request->user()->workerProfile;
        abort_unless($profile, 404, __('Create your worker profile first.'));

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

        $data = $request->validate([
            'status' => ['required', 'in:accepted,rejected,in_progress,completed'],
            // A reason is REQUIRED when rejecting; when accepting it is an optional message to the customer.
            'worker_note' => ['nullable', 'string', 'max:500', Rule::requiredIf($request->input('status') === 'rejected'), 'min:5'],
        ], [
            'worker_note.required' => __('Please tell the customer why you are rejecting this request.'),
            'worker_note.min' => __('The reason must be at least 5 characters.'),
        ]);

        // Lock the row so two concurrent clicks cannot apply conflicting transitions.
        $changed = DB::transaction(function () use ($jobRequest, $data) {
            $job = JobRequest::whereKey($jobRequest->id)->lockForUpdate()->firstOrFail();
            if (! $job->workerCanMoveTo($data['status'])) {
                return false;
            }

            $changes = ['status' => $data['status']];
            if (in_array($data['status'], ['accepted', 'rejected'], true)) {
                $changes['worker_note'] = trim($data['worker_note'] ?? '') ?: null;
                $changes['responded_at'] = now();
            }
            $job->update($changes);

            return true;
        });

        return $changed
            ? back()->with('success', match ($data['status']) {
                'accepted' => __('Request #:id accepted. The customer can now see it.', ['id' => $jobRequest->id]),
                'rejected' => __('Request #:id rejected. The customer will see your reason.', ['id' => $jobRequest->id]),
                default => __('Job request marked as :status.', ['status' => mb_strtolower(\App\Support\Labels::status($data['status']))]),
            })
            : back()->with('error', __('That status change is not allowed for the current state of the request.'));
    }
}
