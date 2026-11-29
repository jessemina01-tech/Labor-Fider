@extends('layouts.app')
@section('title', 'Users')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h3 class="mb-0">Registered users</h3>
    <form method="GET" class="d-flex gap-2">
        <input name="q" value="{{ $q }}" class="form-control" placeholder="Search name or email">
        <select name="role" class="form-select"><option value="">All roles</option>@foreach(\App\Models\User::ROLES as $r)<option value="{{ $r }}" @selected($role === $r)>{{ ucfirst($r) }}</option>@endforeach</select>
        <button class="btn btn-primary">Filter</button>
    </form>
</div>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
    <tbody>
    @forelse($users as $u)
        <tr>
            <td>{{ $u->id }}</td><td>{{ $u->name }}</td><td>{{ $u->email }}</td>
            <td><span class="badge text-bg-secondary">{{ $u->role }}</span></td>
            <td>{!! $u->is_active ? '<span class="badge text-bg-success">Active</span>' : '<span class="badge text-bg-danger">Deactivated</span>' !!}</td>
            <td class="text-end text-nowrap">
                <a href="{{ route('admin.users.edit', $u) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                @if($u->id !== auth()->id())
                    <form method="POST" action="{{ route('admin.users.toggle', $u) }}" class="d-inline">@csrf @method('PATCH')
                        <button class="btn btn-sm btn-outline-{{ $u->is_active ? 'warning' : 'success' }}">{{ $u->is_active ? 'Deactivate' : 'Activate' }}</button></form>
                    <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="d-inline" onsubmit="return confirm('Delete this user permanently?')">@csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">Delete</button></form>
                @endif
            </td>
        </tr>
    @empty <tr><td colspan="6" class="text-center text-muted py-4">No users found.</td></tr> @endforelse
    </tbody></table></div></div>
<div class="mt-3">{{ $users->links() }}</div>
@endsection
