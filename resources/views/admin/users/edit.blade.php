@extends('layouts.app')
@section('title', __('Edit user'))
@section('content')
<div class="row justify-content-center"><div class="col-lg-6"><div class="card p-4">
    <h4 class="mb-3">{{ __('Edit user') }} #{{ $user->id }}</h4>
    <form method="POST" action="{{ route('admin.users.update', $user) }}">@csrf @method('PUT')
        <div class="mb-3"><label class="form-label">{{ __('Name') }}</label><input name="name" value="{{ old('name', $user->name) }}" class="form-control" required></div>
        <div class="mb-3"><label class="form-label">{{ __('Email') }}</label><input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control" required></div>
        <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">{{ __('Role') }}</label><select name="role" class="form-select">@foreach(\App\Models\User::ROLES as $r)<option value="{{ $r }}" @selected(old('role', $user->role) === $r)>{{ \App\Support\Labels::role($r) }}</option>@endforeach</select></div>
            <div class="col-md-6 mb-3"><label class="form-label">{{ __('Status') }}</label><select name="is_active" class="form-select"><option value="1" @selected(old('is_active', (int) $user->is_active) == 1)>{{ __('Active') }}</option><option value="0" @selected(old('is_active', (int) $user->is_active) == 0)>{{ __('Deactivated') }}</option></select></div>
        </div>
        <div class="mb-3"><label class="form-label">{{ __('New password') }} <span class="text-muted small">({{ __('leave blank to keep current') }})</span></label><input type="password" name="password" class="form-control" minlength="8"></div>
        <button class="btn btn-primary">{{ __('Save') }}</button> <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a>
    </form>
</div></div></div>
@endsection
