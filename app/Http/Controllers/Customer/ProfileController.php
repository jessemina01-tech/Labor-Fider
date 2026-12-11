<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** LinkedIn-style "My profile" for a customer: who they are and what they have done on the site. */
class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        $requests = $user->jobRequests();

        return view('customer.profile', [
            'user' => $user,
            'total' => (clone $requests)->count(),
            'completed' => (clone $requests)->where('status', 'completed')->count(),
            'pending' => (clone $requests)->where('status', 'pending')->count(),
            'reviewsGiven' => $user->reviews()->count(),
            'recent' => (clone $requests)->with(['worker.user', 'skill'])->latest()->limit(5)->get(),
        ]);
    }
}
