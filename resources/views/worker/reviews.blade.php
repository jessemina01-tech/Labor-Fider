@extends('layouts.app')
@section('title', __('My Reviews'))
@section('content')
<h3 class="mb-3">{{ __('Customer reviews') }}</h3>
<div class="card p-4 mb-3">@include('partials.rating-summary', ['avg' => $avg, 'count' => $count, 'distribution' => $distribution])</div>
<div class="card"><ul class="list-group list-group-flush">
@forelse($reviews as $r)
    <li class="list-group-item"><div class="d-flex gap-3">
        @include('partials.avatar', ['user' => $r->customer, 'size' => 40])
        <div class="flex-grow-1">
            <div class="d-flex justify-content-between"><strong>{{ $r->customer->name }}</strong><span class="small text-muted">{{ $r->created_at->translatedFormat('M d, Y') }}</span></div>
            <div class="small text-muted">{{ __($r->jobRequest?->skill?->skill_name) }}</div>
            @include('partials.stars',['value'=>$r->rating])<p class="mb-0 mt-1">{{ $r->comment }}</p>
        </div>
    </div></li>
@empty <li class="list-group-item text-muted">{{ __('You have no reviews yet') }}.</li> @endforelse
</ul></div>
<div class="mt-3">{{ $reviews->links() }}</div>
@endsection
