@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Welcome, {{ auth()->user()->name }}</h3>
    <a href="{{ route('workers.index') }}" class="btn btn-primary"><i class="bi bi-search"></i> Find workers</a>
</div>
<h5>Available workers</h5>
<div class="row g-3 mb-4">
    @forelse($workers as $w)
        <div class="col-md-4"><div class="card h-100 p-3">
            <h6 class="mb-1"><a href="{{ route('workers.show', $w) }}" class="text-decoration-none">{{ $w->user->name }}</a></h6>
            <div class="small text-muted mb-1"><i class="bi bi-geo-alt"></i> {{ $w->location }} &middot; {{ $w->experience }} yr exp.</div>
            <div class="mb-2">@include('partials.stars',['value'=>$w->reviews_avg_rating,'count'=>$w->reviews_count])</div>
            <div>@foreach($w->skills as $s)<span class="badge text-bg-light border">{{ $s->skill_name }}</span> @endforeach</div>
        </div></div>
    @empty <p class="text-muted">No workers are available right now.</p> @endforelse
</div>
<h5>My job request history</h5>
@include('customer._requests_table', ['requests' => $requests])
@endsection
