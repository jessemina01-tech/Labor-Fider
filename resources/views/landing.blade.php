@extends('layouts.app')
@section('content')
<div class="hero p-5 mb-4 text-center">
    <h1 class="display-5 fw-bold">Find a skilled worker near you</h1>
    <p class="lead mb-4">Plumbers, electricians, carpenters, painters, cleaners and more &mdash; search by skill, location, availability and ratings.</p>
    @guest
        <a class="btn btn-warning btn-lg me-2" href="{{ route('register') }}">Get started</a>
        <a class="btn btn-outline-light btn-lg" href="{{ route('login') }}">Login</a>
    @else
        <a class="btn btn-warning btn-lg" href="{{ route('dashboard') }}">Go to dashboard</a>
    @endguest
</div>
<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="card h-100 p-3"><h5><i class="bi bi-search text-primary"></i> Search</h5><p class="mb-0 text-muted">Filter {{ $workerCount }} registered workers by name, skill, municipality and rating.</p></div></div>
    <div class="col-md-4"><div class="card h-100 p-3"><h5><i class="bi bi-send text-primary"></i> Request</h5><p class="mb-0 text-muted">Send a job request with your schedule and track it from pending to completed.</p></div></div>
    <div class="col-md-4"><div class="card h-100 p-3"><h5><i class="bi bi-star text-primary"></i> Review</h5><p class="mb-0 text-muted">Rate the worker after the job so others can hire with confidence.</p></div></div>
</div>
<h4>Popular services</h4>
<div class="d-flex flex-wrap gap-2">
    @forelse($skills as $s)<span class="badge rounded-pill text-bg-light border fs-6 fw-normal">{{ $s->skill_name }}</span>@empty<span class="text-muted">No services yet.</span>@endforelse
</div>
@endsection
