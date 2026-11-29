@extends('layouts.app')
@section('title', 'My Reviews')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3"><h3 class="mb-0">Customer reviews</h3><div>@include('partials.stars',['value'=>$avg,'count'=>$count])</div></div>
<div class="card"><ul class="list-group list-group-flush">
@forelse($reviews as $r)
    <li class="list-group-item"><div class="d-flex justify-content-between"><strong>{{ $r->customer->name }}</strong><span class="small text-muted">{{ $r->created_at->format('M d, Y') }}</span></div>
        <div class="small text-muted">{{ $r->jobRequest->skill?->skill_name }}</div>@include('partials.stars',['value'=>$r->rating])<p class="mb-0 mt-1">{{ $r->comment }}</p></li>
@empty <li class="list-group-item text-muted">You have no reviews yet.</li> @endforelse
</ul></div>
<div class="mt-3">{{ $reviews->links() }}</div>
@endsection
