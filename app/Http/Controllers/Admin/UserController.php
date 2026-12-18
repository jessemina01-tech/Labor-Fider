<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WorkerProfile;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Admin: manage registered users, activate / deactivate accounts. */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->query('q');
        $role = $request->query('role');

        $users = User::query()
            ->when($q, function ($query) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn ($w) => $w->where('name', 'ilike', $like)->orWhere('email', 'ilike', $like));
            })
            ->when(in_array($role, User::ROLES, true), fn ($query) => $query->where('role', $role))
            ->orderBy('id')->paginate(15)->withQueryString();

        return view('admin.users.index', compact('users', 'q', 'role'));
    }

    public function edit(User $user) { return view('admin.users.edit', compact('user')); }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(User::ROLES)],
            'is_active' => ['required', 'boolean'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        if ($user->id === $request->user()->id && ($data['role'] !== User::ROLE_ADMIN || ! $data['is_active'])) {
            return back()->withInput()->with('error', __('You cannot demote or deactivate your own account.'));
        }
        if (empty($data['password'])) {
            unset($data['password']);   // keep the current password
        }

        DB::transaction(function () use ($user, $data) {
            $user->update($data);
            // A user switched to "worker" needs a profile row so they can sign in to a working dashboard.
            if ($user->role === User::ROLE_WORKER && ! $user->workerProfile()->exists()) {
                WorkerProfile::create(['user_id' => $user->id, 'location' => 'Not set']);
            }
        });

        return redirect()->route('admin.users.index')->with('success', __('User updated.'));
    }

    public function toggle(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', __('You cannot deactivate your own account.'));
        }
        $user->update(['is_active' => ! $user->is_active]);
        if (! $user->is_active) {
            $user->tokens()->delete();   // a deactivated user's API tokens stop working at once
        }

        return back()->with('success', __($user->is_active ? ':name activated.' : ':name deactivated.', ['name' => $user->name]));
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', __('You cannot delete your own account.'));
        }
        try {
            DB::transaction(fn () => $user->delete());
            $user->tokens()->delete();   // no orphan API tokens
        } catch (QueryException $e) {
            // 23503 = foreign_key_violation (ON DELETE RESTRICT on job_requests / reviews)
            if (in_array($e->errorInfo[0] ?? '', ['23001', '23503'], true)) {
                return back()->with('error', __('This user has job history and cannot be deleted. Deactivate the account instead.'));
            }
            throw $e;
        }

        return redirect()->route('admin.users.index')->with('success', __('User deleted.'));
    }
}
