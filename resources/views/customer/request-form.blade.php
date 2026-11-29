@extends('layouts.app')
@section('title', 'Request a service')
@section('content')
<div class="row justify-content-center"><div class="col-lg-7"><div class="card p-4">
    <h4>Request a service from {{ $worker->user->name }}</h4>
    <p class="text-muted small"><i class="bi bi-geo-alt"></i> {{ $worker->location }} &middot; {{ ucfirst($worker->availability) }}</p>
    <form method="POST" action="{{ route('customer.requests.store') }}">@csrf
        <input type="hidden" name="worker_id" value="{{ $worker->id }}">
        <div class="mb-3"><label class="form-label">Required service *</label>
            <select name="skill_id" class="form-select" required><option value="">Select…</option>
                @foreach($worker->skills as $s)<option value="{{ $s->id }}" @selected(old('skill_id') == $s->id)>{{ $s->skill_name }}</option>@endforeach</select>
            @if($worker->skills->isEmpty())<div class="form-text text-danger">This worker has not listed any skills yet.</div>@endif</div>
        <div class="mb-3"><label class="form-label">Job description *</label><textarea name="description" rows="4" class="form-control" required minlength="10" placeholder="Describe what needs to be done">{{ old('description') }}</textarea></div>
        <div class="row">
            <div class="col-md-7 mb-3"><label class="form-label">Job location *</label><input name="location" value="{{ old('location') }}" class="form-control" required placeholder="Address / barangay / municipality"></div>
            <div class="col-md-5 mb-3"><label class="form-label">Preferred date *</label><input type="date" name="preferred_date" min="{{ now()->toDateString() }}" value="{{ old('preferred_date') }}" class="form-control" required></div>
        </div>
        <button class="btn btn-primary">Send request</button>
        <a href="{{ route('workers.show', $worker) }}" class="btn btn-outline-secondary">Back</a>
    </form>
</div></div></div>
@endsection
