@extends('layouts.app')
@section('title', 'Find Workers')
@section('content')
<h3 class="mb-3">Worker Directory</h3>
<form method="GET" class="card p-3 mb-4"><div class="row g-2 align-items-end">
    <div class="col-md-3"><label class="form-label small">Name</label><input name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Worker name"></div>
    <div class="col-md-2"><label class="form-label small">Skill</label>
        <select name="skill" class="form-select"><option value="">All</option>@foreach($skills as $s)<option value="{{ $s->id }}" @selected(($filters['skill'] ?? '') == $s->id)>{{ $s->skill_name }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label small">Location</label><input name="location" value="{{ $filters['location'] ?? '' }}" class="form-control" placeholder="Municipality"></div>
    <div class="col-md-2"><label class="form-label small">Availability</label>
        <select name="availability" class="form-select"><option value="">Any</option>@foreach(\App\Models\WorkerProfile::AVAILABILITY as $a)<option value="{{ $a }}" @selected(($filters['availability'] ?? '') === $a)>{{ ucfirst($a) }}</option>@endforeach</select></div>
    <div class="col-md-1"><label class="form-label small">Min ★</label>
        <select name="min_rating" class="form-select"><option value="">Any</option>@for($i=1;$i<=5;$i++)<option value="{{ $i }}" @selected(($filters['min_rating'] ?? '') == $i)>{{ $i }}+</option>@endfor</select></div>
    <div class="col-md-2 d-flex gap-1"><button class="btn btn-primary flex-fill">Search</button><a href="{{ route('workers.index') }}" class="btn btn-outline-secondary">Reset</a></div>
</div></form>

<div class="row g-3">
@forelse($workers as $w)
    <div class="col-md-6 col-lg-4"><div class="card h-100 p-3">
        <div class="d-flex justify-content-between">
            <h5 class="mb-1"><a href="{{ route('workers.show', $w) }}" class="text-decoration-none">{{ $w->user->name }}</a></h5>
            <span class="badge align-self-start text-bg-{{ ['available'=>'success','busy'=>'warning','unavailable'=>'secondary'][$w->availability] }}">{{ ucfirst($w->availability) }}</span>
        </div>
        <div class="small text-muted mb-1"><i class="bi bi-geo-alt"></i> {{ $w->location }} &middot; {{ $w->experience }} yr exp.</div>
        <div class="mb-2">@include('partials.stars',['value'=>$w->reviews_avg_rating,'count'=>$w->reviews_count])</div>
        <div class="mb-3">@foreach($w->skills as $s)<span class="badge text-bg-light border">{{ $s->skill_name }}</span> @endforeach</div>
        <div class="mt-auto d-flex gap-2">
            <a href="{{ route('workers.show', $w) }}" class="btn btn-sm btn-outline-secondary">Profile</a>
            @if(auth()->user()->isCustomer() && $w->availability !== 'unavailable')<a href="{{ route('customer.requests.create', ['worker'=>$w->id]) }}" class="btn btn-sm btn-primary">Request service</a>@endif
        </div>
    </div></div>
@empty <div class="col-12"><div class="alert alert-info">No workers match your search.</div></div> @endforelse
</div>
<div class="mt-4">{{ $workers->links() }}</div>
@endsection
