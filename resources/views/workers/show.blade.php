@extends('layouts.app')
@section('title', $worker->user->name)
@section('content')
<div class="row g-3">
    <div class="col-lg-4"><div class="card p-4">
        <h4 class="mb-1">{{ $worker->user->name }}</h4>
        <div class="mb-2">@include('partials.stars',['value'=>$worker->reviews_avg_rating,'count'=>$worker->reviews_count])</div>
        <p class="mb-1"><i class="bi bi-geo-alt"></i> {{ $worker->location }}</p>
        <p class="mb-1"><i class="bi bi-briefcase"></i> {{ $worker->experience }} years experience</p>
        <p class="mb-2">Availability: <span class="badge text-bg-{{ ['available'=>'success','busy'=>'warning','unavailable'=>'secondary'][$worker->availability] }}">{{ ucfirst($worker->availability) }}</span></p>
        <div class="mb-3">@foreach($worker->skills as $s)<span class="badge text-bg-light border">{{ $s->skill_name }}</span> @endforeach</div>
        @if(auth()->user()->isCustomer() && $worker->availability !== 'unavailable')
            <a href="{{ route('customer.requests.create', ['worker'=>$worker->id]) }}" class="btn btn-primary">Request service</a>
        @endif
    </div></div>
    <div class="col-lg-8">
        <div class="card p-4 mb-3"><h5>About</h5><p class="mb-0">{{ $worker->description ?: 'This worker has not added a description yet.' }}</p></div>
        <div class="card"><div class="card-header bg-white fw-semibold">Customer reviews</div>
            <ul class="list-group list-group-flush">
            @forelse($reviews as $r)
                <li class="list-group-item"><div class="d-flex justify-content-between"><strong>{{ $r->customer->name }}</strong><span class="small text-muted">{{ $r->created_at->diffForHumans() }}</span></div>
                    @include('partials.stars',['value'=>$r->rating])<p class="mb-0 mt-1">{{ $r->comment }}</p></li>
            @empty <li class="list-group-item text-muted">No reviews yet.</li> @endforelse
            </ul>
            <div class="card-body pb-0">{{ $reviews->links() }}</div>
        </div>
    </div>
</div>
@endsection
