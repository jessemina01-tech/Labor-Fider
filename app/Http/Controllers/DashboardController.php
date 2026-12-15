<?php

namespace App\Http\Controllers;

use App\Models\JobRequest;
use App\Models\User;
use App\Models\WorkerProfile;
use Illuminate\Http\Request;

/** One entry point, three role-specific dashboards. */
class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return match ($user->role) {
            User::ROLE_ADMIN => $this->admin(),
            User::ROLE_WORKER => $this->worker($user),
            default => $this->customer($user),
        };
    }

    private function admin()
    {
        return view('dashboard.admin', [
            'totalUsers' => User::count(),
            'totalWorkers' => User::where('role', User::ROLE_WORKER)->count(),
            'totalCustomers' => User::where('role', User::ROLE_CUSTOMER)->count(),
            'totalRequests' => JobRequest::count(),
            'completedJobs' => JobRequest::where('status', 'completed')->count(),
            'recent' => JobRequest::with(['customer', 'worker.user', 'skill'])->latest()->limit(8)->get(),
        ]);
    }

    private function customer(User $user)
    {
        return view('dashboard.customer', [
            'workers' => WorkerProfile::with(['user', 'skills'])->withRatings()
                ->where('availability', 'available')->orderByRaw('reviews_avg_rating DESC NULLS LAST')->limit(6)->get(),
            'requests' => $user->jobRequests()->with(['worker.user', 'skill', 'review'])->latest()->limit(10)->get(),
            // Workers' answers from the last 7 days (accepted / rejected)
            'updates' => $user->jobRequests()->with(['worker.user', 'skill'])
                ->whereIn('status', ['accepted', 'rejected'])
                ->where('responded_at', '>=', now()->subDays(7))
                ->latest('responded_at')->get(),
        ]);
    }

    private function worker(User $user)
    {
        $profile = $user->workerProfile;
        if (! $profile) {
            return redirect()->route('worker.profile.edit')->with('error', __('Please complete your worker profile first.'));
        }

        $mine = $profile->jobRequests();

        return view('dashboard.worker', [
            'profile' => $profile->loadMissing('skills'),
            'avgRating' => $profile->reviews()->avg('rating'),
            'incoming' => (clone $mine)->where('status', 'pending')->count(),
            'accepted' => (clone $mine)->whereIn('status', ['accepted', 'in_progress'])->count(),
            'completed' => (clone $mine)->where('status', 'completed')->count(),
            'recent' => (clone $mine)->with(['customer', 'skill'])->where('status', 'pending')->latest()->limit(5)->get(),
        ]);
    }
}
