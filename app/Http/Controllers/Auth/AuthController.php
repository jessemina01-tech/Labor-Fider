<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WorkerProfile;
use App\Support\DbContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function showLogin() { return view('auth.login'); }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // is_active => deactivated accounts cannot sign in.
        if (! Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            return back()->withErrors(['email' => __('Invalid credentials, or the account is deactivated.')])->onlyInput('email');
        }

        $request->session()->regenerate();
        DbContext::set(Auth::user());

        return redirect()->intended(route('dashboard'));
    }

    public function showRegister() { return view('auth.register'); }

    public function register(Request $request): RedirectResponse
    {
        $isWorker = $request->input('role') === User::ROLE_WORKER;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in([User::ROLE_CUSTOMER, User::ROLE_WORKER])], // never 'admin'
            'phone' => [Rule::requiredIf($isWorker), 'nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'location' => [Rule::requiredIf($isWorker), 'nullable', 'string', 'max:100'],
        ]);

        // User + worker profile must both succeed or both fail -> transaction.
        $user = DB::transaction(function () use ($data, $isWorker) {
            $user = User::create([
                'name' => $data['name'], 'email' => $data['email'],
                'password' => $data['password'], 'role' => $data['role'],
            ]);

            if ($isWorker) {
                DbContext::set($user); // RLS: the new worker may insert their own profile
                WorkerProfile::create([
                    'user_id' => $user->id, 'phone' => $data['phone'],
                    'location' => $data['location'], 'availability' => 'available', 'experience' => 0,
                ]);
            }

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();
        DbContext::set($user);

        return redirect()->route('dashboard')->with('success', __('Welcome to Labor-Finder!'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        DbContext::set(null);

        return redirect()->route('home');
    }
}
