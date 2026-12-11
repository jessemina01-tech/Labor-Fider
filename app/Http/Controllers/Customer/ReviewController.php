<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\JobRequest;
use App\Models\Review;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Customers review a worker once a job is completed (one review per job request). */
class ReviewController extends Controller
{
    public function create(Request $request, JobRequest $jobRequest)
    {
        $this->authorizeReview($request, $jobRequest);
        if ($err = $this->reviewProblem($jobRequest)) {
            return redirect()->route('customer.requests.index')->with('error', $err);
        }

        return view('customer.review-form', ['job' => $jobRequest->load(['worker.user', 'skill'])]);
    }

    public function store(Request $request, JobRequest $jobRequest)
    {
        $this->authorizeReview($request, $jobRequest);

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($err = $this->reviewProblem($jobRequest)) {
            return redirect()->route('customer.requests.index')->with('error', $err);
        }

        try {
            DB::transaction(fn () => Review::create($data + [
                'job_request_id' => $jobRequest->id,
                'customer_id' => $request->user()->id,
                'worker_id' => $jobRequest->worker_id,
            ]));
        } catch (QueryException $e) {
            // 23505 = unique violation (double submit race), P0001 = trigger rule
            $state = $e->errorInfo[0] ?? '';
            $msg = $state === '23505' ? __('You have already reviewed this job.') : __('The review could not be saved.');
            return redirect()->route('customer.requests.index')->with('error', $msg);
        }

        return redirect()->route('customer.requests.index')->with('success', __('Thank you! Your review was submitted.'));
    }

    private function authorizeReview(Request $request, JobRequest $job): void
    {
        abort_unless((int) $job->customer_id === (int) $request->user()->id, 403);
    }

    private function reviewProblem(JobRequest $job): ?string
    {
        if ($job->status !== 'completed') return __('You can only review completed jobs.');
        if ($job->review()->exists()) return __('You have already reviewed this job.');
        return null;
    }
}
