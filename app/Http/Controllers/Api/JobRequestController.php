<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\JobRequestResource;
use App\Models\JobRequest;
use App\Models\User;
use App\Models\WorkerProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Job requests as JSON. The role rules are the same as on the website, and the
 * database (Row-Level Security) applies them a second time: a customer never sees
 * another customer's request, a worker only sees requests assigned to them.
 */
class JobRequestController extends Controller
{
    private const WITH = ['customer', 'worker.user', 'skill'];

    public function index(Request $request)
    {
        $user = $request->user();

        $query = match ($user->role) {
            User::ROLE_CUSTOMER => $user->jobRequests(),
            User::ROLE_WORKER => $user->workerProfile ? $user->workerProfile->jobRequests() : JobRequest::whereRaw('1 = 0'),
            default => JobRequest::query(),
        };

        $status = $request->query('status');
        $perPage = min(max((int) $request->query('per_page', 10), 1), 50);

        return JobRequestResource::collection(
            $query->with(self::WITH)
                ->when(in_array($status, JobRequest::STATUSES, true), fn ($q) => $q->where('status', $status))
                ->latest()->paginate($perPage)->withQueryString()
        );
    }

    public function show(Request $request, int $id): JobRequestResource
    {
        $job = JobRequest::with(self::WITH)->findOrFail($id);   // RLS hides other people's requests -> 404
        $this->mustBeInvolved($request->user(), $job);

        return new JobRequestResource($job);
    }

    /** Customer sends a job request. */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isCustomer(), 403);

        $data = $request->validate([
            'worker_id' => ['required', 'integer', 'exists:worker_profiles,id'],
            'skill_id' => ['required', 'integer', 'exists:skills,id'],
            'description' => ['required', 'string', 'min:10', 'max:2000'],
            'location' => ['required', 'string', 'max:150'],
            'preferred_date' => ['required', 'date', 'after_or_equal:today'],
        ]);

        $worker = WorkerProfile::with('user')->findOrFail($data['worker_id']);

        if (! $worker->user->is_active || $worker->availability === 'unavailable') {
            return response()->json(['message' => __('This worker is not accepting requests right now.')], 422);
        }
        if (! $worker->skills()->where('skills.id', $data['skill_id'])->exists()) {
            throw ValidationException::withMessages(['skill_id' => [__('This worker does not offer the selected service.')]]);
        }

        $job = JobRequest::create($data + ['customer_id' => $user->id, 'status' => 'pending']);

        return (new JobRequestResource($job->load(self::WITH)))->response()->setStatusCode(201);
    }

    /** Worker accepts, rejects (reason required) or moves a job forward. */
    public function update(Request $request, int $id)
    {
        $user = $request->user();
        abort_unless($user->isWorker() && $user->workerProfile, 403);

        $job = JobRequest::findOrFail($id);
        abort_unless((int) $job->worker_id === (int) $user->workerProfile->id, 403);

        $data = $request->validate([
            'status' => ['required', 'in:accepted,rejected,in_progress,completed'],
            'worker_note' => ['nullable', 'string', 'max:500', Rule::requiredIf($request->input('status') === 'rejected'), 'min:5'],
        ], [
            'worker_note.required' => __('Please tell the customer why you are rejecting this request.'),
            'worker_note.min' => __('The reason must be at least 5 characters.'),
        ]);

        $changed = DB::transaction(function () use ($job, $data) {
            $locked = JobRequest::whereKey($job->id)->lockForUpdate()->firstOrFail();
            if (! $locked->workerCanMoveTo($data['status'])) {
                return false;
            }
            $changes = ['status' => $data['status']];
            if (in_array($data['status'], ['accepted', 'rejected'], true)) {
                $changes['worker_note'] = trim($data['worker_note'] ?? '') ?: null;
                $changes['responded_at'] = now();
            }
            $locked->update($changes);

            return true;
        });

        if (! $changed) {
            return response()->json(['message' => __('That status change is not allowed for the current state of the request.')], 409);
        }

        return new JobRequestResource($job->fresh(self::WITH));
    }

    /** Customer cancels a request that is still pending. */
    public function cancel(Request $request, int $id)
    {
        $user = $request->user();
        $job = JobRequest::findOrFail($id);
        abort_unless((int) $job->customer_id === (int) $user->id, 403);

        $cancelled = DB::transaction(function () use ($job) {
            $locked = JobRequest::whereKey($job->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') {
                return false;
            }
            $locked->update(['status' => 'cancelled']);

            return true;
        });

        if (! $cancelled) {
            return response()->json(['message' => __('Only pending requests can be cancelled.')], 409);
        }

        return new JobRequestResource($job->fresh(self::WITH));
    }

    private function mustBeInvolved(User $user, JobRequest $job): void
    {
        $allowed = $user->isAdmin()
            || ($user->isCustomer() && (int) $job->customer_id === (int) $user->id)
            || ($user->isWorker() && $user->workerProfile && (int) $job->worker_id === (int) $user->workerProfile->id);

        abort_unless($allowed, 403);
    }
}
