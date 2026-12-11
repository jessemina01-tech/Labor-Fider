@extends('layouts.app')
@section('title', __('Users'))
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h3 class="mb-0">{{ __('Registered users') }}</h3>
    <form method="GET" class="d-flex gap-2">
        <input name="q" value="{{ $q }}" class="form-control" placeholder="{{ __('Search name or email') }}">
        <select name="role" class="form-select"><option value="">{{ __('All roles') }}</option>@foreach(\App\Models\User::ROLES as $r)<option value="{{ $r }}" @selected($role === $r)>{{ \App\Support\Labels::role($r) }}</option>@endforeach</select>
        <button class="btn btn-primary">{{ __('Filter') }}</button>
    </form>
</div>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>#</th><th>{{ __('Name') }}</th><th>{{ __('Email') }}</th><th>{{ __('Role') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Actions') }}</th></tr></thead>
    <tbody>
    @forelse($users as $u)
        <tr>
            <td>{{ $u->id }}</td><td><div class="d-flex align-items-center gap-2">@include('partials.avatar', ['user' => $u, 'size' => 32, 'zoom' => true]){{ $u->name }}</div></td><td>{{ $u->email }}</td>
            <td><span class="badge text-bg-secondary">{{ \App\Support\Labels::role($u->role) }}</span></td>
            <td>{!! $u->is_active ? '<span class="badge text-bg-success">'.e(__('Active')).'</span>' : '<span class="badge text-bg-danger">'.e(__('Deactivated')).'</span>' !!}</td>
            <td class="text-end text-nowrap">
                <a href="{{ route('admin.users.edit', $u) }}" class="btn btn-sm btn-outline-primary">{{ __('Edit') }}</a>
                @if($u->id !== auth()->id())
                    <form method="POST" action="{{ route('admin.users.toggle', $u) }}" class="d-inline">@csrf @method('PATCH')
                        <button class="btn btn-sm btn-outline-{{ $u->is_active ? 'warning' : 'success' }}">{{ $u->is_active ? __('Deactivate') : __('Activate') }}</button></form>
                    <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="d-inline" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('Delete this user permanently?')) }})">@csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger">{{ __('Delete') }}</button></form>
                @endif
            </td>
        </tr>
    @empty <tr><td colspan="6" class="text-center text-muted py-4">{{ __('No users found') }}.</td></tr> @endforelse
    </tbody></table></div></div>
<div class="mt-3">{{ $users->links() }}</div>
@endsection
