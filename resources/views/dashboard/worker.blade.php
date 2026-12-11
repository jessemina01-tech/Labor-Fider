@extends('layouts.app')
@section('title', __('Worker Dashboard'))
@section('content')
<h3 class="mb-3">{{ __('Worker Dashboard') }}</h3>
@unless(auth()->user()->hasPhoto())
<div class="alert alert-warning d-flex justify-content-between align-items-center"><span><i class="bi bi-camera"></i> <strong>{{ __('Add a profile photo') }}.</strong> {{ __('Customers want to know who is coming to their home. Workers with a photo are easier to trust') }}.</span><a href="{{ route('account.edit') }}" class="btn btn-sm btn-primary">{{ __('Add photo') }}</a></div>
@endunless
<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="card stat-card p-3"><div class="text-muted small">{{ __('Incoming requests') }}</div><div class="display-6">{{ $incoming }}</div></div></div>
    <div class="col-md-3"><div class="card stat-card p-3"><div class="text-muted small">{{ __('Accepted / in progress') }}</div><div class="display-6">{{ $accepted }}</div></div></div>
    <div class="col-md-3"><div class="card stat-card p-3"><div class="text-muted small">{{ __('Completed jobs') }}</div><div class="display-6">{{ $completed }}</div></div></div>
    <div class="col-md-3"><div class="card stat-card p-3"><div class="text-muted small">{{ __('Average rating') }}</div><div class="mt-2">@include('partials.stars',['value'=>$avgRating])</div></div></div>
</div>
<div class="row g-3">
    <div class="col-lg-4"><div class="card p-3">
        <h5>{{ __('My profile') }}</h5>
        <p class="mb-1"><i class="bi bi-geo-alt"></i> {{ $profile->location }}</p>
        <p class="mb-1"><i class="bi bi-telephone"></i> {{ $profile->phone ?? '—' }}</p>
        <p class="mb-1"><i class="bi bi-briefcase"></i> {{ trans_choice('{1} :count year of experience|[0,*] :count years of experience', (int) $profile->experience) }}</p>
        <p class="mb-2">{{ __('Availability') }}: <span class="badge text-bg-{{ ['available'=>'success','busy'=>'warning','unavailable'=>'secondary'][$profile->availability] }}">{{ \App\Support\Labels::availability($profile->availability) }}</span></p>
        <div class="mb-3">@forelse($profile->skills as $s)<span class="badge text-bg-light border">{{ __($s->skill_name) }}</span> @empty <span class="text-muted small">{{ __('No skills added yet') }}.</span> @endforelse</div>
        <a href="{{ route('worker.profile.edit') }}" class="btn btn-sm btn-outline-primary">{{ __('Edit profile') }}</a>
    </div></div>
    <div class="col-lg-8"><div class="card"><div class="card-header bg-white fw-semibold">{{ __('Pending requests') }}</div>
        <ul class="list-group list-group-flush">
        @forelse($recent as $r)
            <li class="list-group-item d-flex justify-content-between align-items-start">
                <div class="d-flex gap-2"><div>@include('partials.avatar', ['user' => $r->customer, 'size' => 40, 'zoom' => true])</div><div><strong>{{ $r->customer->name }}</strong> &middot; {{ __($r->skill?->skill_name ?? 'Service') }}<br><span class="small text-muted">{{ \Illuminate\Support\Str::limit($r->description, 90) }} &middot; {{ $r->preferred_date->translatedFormat('M d') }}</span></div></div>
                <a href="{{ route('worker.requests.index', ['status'=>'pending']) }}" class="btn btn-sm btn-primary">{{ __('Review') }}</a>
            </li>
        @empty <li class="list-group-item text-muted">{{ __('No pending requests') }}.</li> @endforelse
        </ul></div></div>
</div>
@endsection
