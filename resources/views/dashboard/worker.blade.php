@extends('layouts.app')
@section('title', 'Worker Dashboard')
@section('content')
<h3 class="mb-3">Worker Dashboard</h3>
<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="card stat-card p-3"><div class="text-muted small">Incoming requests</div><div class="display-6">{{ $incoming }}</div></div></div>
    <div class="col-md-3"><div class="card stat-card p-3"><div class="text-muted small">Accepted / in progress</div><div class="display-6">{{ $accepted }}</div></div></div>
    <div class="col-md-3"><div class="card stat-card p-3"><div class="text-muted small">Completed jobs</div><div class="display-6">{{ $completed }}</div></div></div>
    <div class="col-md-3"><div class="card stat-card p-3"><div class="text-muted small">Average rating</div><div class="mt-2">@include('partials.stars',['value'=>$avgRating])</div></div></div>
</div>
<div class="row g-3">
    <div class="col-lg-4"><div class="card p-3">
        <h5>My profile</h5>
        <p class="mb-1"><i class="bi bi-geo-alt"></i> {{ $profile->location }}</p>
        <p class="mb-1"><i class="bi bi-telephone"></i> {{ $profile->phone ?? '—' }}</p>
        <p class="mb-1"><i class="bi bi-briefcase"></i> {{ $profile->experience }} years experience</p>
        <p class="mb-2">Availability: <span class="badge text-bg-{{ ['available'=>'success','busy'=>'warning','unavailable'=>'secondary'][$profile->availability] }}">{{ ucfirst($profile->availability) }}</span></p>
        <div class="mb-3">@forelse($profile->skills as $s)<span class="badge text-bg-light border">{{ $s->skill_name }}</span> @empty <span class="text-muted small">No skills added yet.</span> @endforelse</div>
        <a href="{{ route('worker.profile.edit') }}" class="btn btn-sm btn-outline-primary">Edit profile</a>
    </div></div>
    <div class="col-lg-8"><div class="card"><div class="card-header bg-white fw-semibold">Pending requests</div>
        <ul class="list-group list-group-flush">
        @forelse($recent as $r)
            <li class="list-group-item d-flex justify-content-between align-items-start">
                <div><strong>{{ $r->customer->name }}</strong> &middot; {{ $r->skill?->skill_name ?? 'Service' }}<br><span class="small text-muted">{{ \Illuminate\Support\Str::limit($r->description, 90) }} &middot; {{ $r->preferred_date->format('M d') }}</span></div>
                <a href="{{ route('worker.requests.index', ['status'=>'pending']) }}" class="btn btn-sm btn-primary">Review</a>
            </li>
        @empty <li class="list-group-item text-muted">No pending requests.</li> @endforelse
        </ul></div></div>
</div>
@endsection
