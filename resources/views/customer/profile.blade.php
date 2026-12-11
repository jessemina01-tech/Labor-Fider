@extends('layouts.app')
@section('title', __('My profile'))
@section('content')
<div class="card overflow-hidden mb-3">
    <div class="profile-cover"></div>
    <div class="px-4 pb-4">
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-2" style="margin-top:-72px">
            <div class="position-relative">
                <span class="avatar-ring">@include('partials.avatar', ['user' => $user, 'size' => 144, 'zoom' => true])</span>
                <button type="button" class="btn btn-light border rounded-circle position-absolute shadow-sm" style="right:2px;bottom:6px;width:38px;height:38px;padding:0"
                        data-bs-toggle="modal" data-bs-target="#photoModal" title="{{ $user->hasPhoto() ? __('Change photo') : __('Add a photo') }}"><i class="bi bi-camera-fill"></i></button>
            </div>
            <div class="d-flex gap-2 pt-5">
                <a href="{{ route('account.edit') }}" class="btn btn-primary"><i class="bi bi-pencil"></i> {{ __('Edit account') }}</a>
                <a href="{{ route('workers.index') }}" class="btn btn-outline-secondary"><i class="bi bi-search"></i> {{ __('Find workers') }}</a>
            </div>
        </div>
        <h3 class="mt-3 mb-0">{{ $user->name }}</h3>
        <div class="fs-6 text-muted">{{ __('Customer') }}</div>
        <div class="mt-2 d-flex flex-wrap gap-3 small text-muted">
            <span><i class="bi bi-envelope"></i> {{ $user->email }}</span>
            <span><i class="bi bi-calendar-check"></i> {{ __('Member since') }} {{ $user->created_at->translatedFormat('F Y') }}</span>
        </div>
    </div>
</div>

@unless($user->hasPhoto())
<div class="alert alert-info d-flex justify-content-between align-items-center"><span><i class="bi bi-camera"></i> {{ __('Add a profile photo so workers can identify you when they come to your home. It keeps everyone safe') }}.</span><button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#photoModal">{{ __('Add photo') }}</button></div>
@endunless

<div class="row g-3">
    <div class="col-lg-8">
        <div class="row g-3 mb-3">
            <div class="col-6 col-md-3"><div class="card stat-card p-3 text-center"><div class="text-muted small">{{ __('Requests sent') }}</div><div class="display-6">{{ $total }}</div></div></div>
            <div class="col-6 col-md-3"><div class="card stat-card p-3 text-center"><div class="text-muted small">{{ __('Pending') }}</div><div class="display-6">{{ $pending }}</div></div></div>
            <div class="col-6 col-md-3"><div class="card stat-card p-3 text-center"><div class="text-muted small">{{ __('Completed') }}</div><div class="display-6">{{ $completed }}</div></div></div>
            <div class="col-6 col-md-3"><div class="card stat-card p-3 text-center"><div class="text-muted small">{{ __('Reviews given') }}</div><div class="display-6">{{ $reviewsGiven }}</div></div></div>
        </div>
        <div class="card"><div class="card-header bg-white d-flex justify-content-between"><span class="fw-semibold">{{ __('Recent requests') }}</span><a href="{{ route('customer.requests.index') }}" class="small text-decoration-none">{{ __('See all') }}</a></div>
            <ul class="list-group list-group-flush">
            @forelse($recent as $r)
                <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2">@include('partials.avatar', ['user' => $r->worker->user, 'size' => 36])
                        <div><a href="{{ route('customer.requests.show', $r) }}" class="text-decoration-none fw-semibold">#{{ $r->id }} &middot; {{ __($r->skill?->skill_name ?? 'Service') }}</a><div class="small text-muted">{{ $r->worker->user->name }} &middot; {{ $r->preferred_date->translatedFormat('M d, Y') }}</div></div></div>
                    @include('partials.status', ['status' => $r->status])
                </li>
            @empty<li class="list-group-item text-muted">{{ __('No requests yet') }}. <a href="{{ route('workers.index') }}">{{ __('Find a worker') }}</a>.</li>@endforelse
            </ul>
        </div>
    </div>
    <div class="col-lg-4"><div class="card p-4"><h6 class="mb-3">{{ __('Account details') }}</h6>
        <dl class="mb-2 small">
            <dt>{{ __('Full name') }}</dt><dd>{{ $user->name }}</dd>
            <dt>{{ __('Email (login)') }}</dt><dd>{{ $user->email }}</dd>
            <dt>{{ __('Account type') }}</dt><dd>{{ __('Customer') }}</dd>
            <dt>{{ __('Member since') }}</dt><dd class="mb-0">{{ $user->created_at->translatedFormat('F d, Y') }}</dd>
        </dl>
        <div class="small text-muted"><i class="bi bi-shield-lock"></i> {{ __('Only you, administrators and workers you sent a request to can see your photo') }}.</div>
    </div></div>
</div>
@include('partials.photo-modal', ['user' => $user])
@endsection
