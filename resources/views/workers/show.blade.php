@extends('layouts.app')
@section('title', $worker->user->name)
@section('content')
<div class="row g-3">
    <div class="col-lg-4"><div class="card p-4 text-center text-lg-start">
        <div class="mb-3 text-center">@include('partials.avatar', ['user' => $worker->user, 'size' => 140, 'zoom' => true])</div>
        <h4 class="mb-1 text-center">{{ $worker->user->name }}</h4>
        <div class="mb-3 text-center">@include('partials.stars',['value'=>$worker->reviews_avg_rating,'count'=>$worker->reviews_count])</div>
        @unless($worker->user->hasPhoto())<div class="alert alert-warning py-2 small"><i class="bi bi-exclamation-triangle"></i> {{ __('This worker has not added a profile photo yet') }}.</div>@endunless
        <p class="mb-1 text-start"><i class="bi bi-geo-alt"></i> {{ $worker->location }}</p>
        <p class="mb-1 text-start"><i class="bi bi-calendar-check"></i> {{ __('Member since') }} {{ $worker->user->created_at->translatedFormat('F Y') }}</p>
        <p class="mb-1 text-start"><i class="bi bi-briefcase"></i> {{ trans_choice('{1} :count year of experience|[0,*] :count years of experience', (int) $worker->experience) }}</p>
        <p class="mb-2 text-start">{{ __('Availability') }}: <span class="badge text-bg-{{ ['available'=>'success','busy'=>'warning','unavailable'=>'secondary'][$worker->availability] }}">{{ \App\Support\Labels::availability($worker->availability) }}</span></p>
        <div class="mb-3 text-start">@foreach($worker->skills as $s)<span class="badge text-bg-light border">{{ __($s->skill_name) }}</span> @endforeach</div>
        @if(auth()->user()->isCustomer() && $worker->availability !== 'unavailable')
            <a href="{{ route('customer.requests.create', ['worker'=>$worker->id]) }}" class="btn btn-primary">{{ __('Request service') }}</a>
        @endif
    </div></div>
    <div class="col-lg-8">
        <div class="card p-4 mb-3"><h5>{{ __('About') }}</h5><p class="mb-0">{{ $worker->description ?: __('This worker has not added a description yet.') }}</p></div>

        <div class="card p-4 mb-3" id="reviews">
            <h5 class="mb-3">{{ __('Ratings & reviews') }}</h5>
            @include('partials.rating-summary', ['avg' => $worker->reviews_avg_rating, 'count' => $worker->reviews_count, 'distribution' => $distribution])
        </div>

        <div class="card"><div class="card-header bg-white fw-semibold">{{ __('What customers say') }}</div>
            <ul class="list-group list-group-flush">
            @forelse($reviews as $r)
                <li class="list-group-item">
                    <div class="d-flex gap-3">
                        {{-- initials only: customers' photos are private --}}
                        @include('partials.avatar', ['user' => $r->customer, 'size' => 40, 'photo' => false])
                        <div class="flex-grow-1">
                            <div class="d-flex justify-content-between flex-wrap">
                                <strong>{{ $r->customer->shortName() }}</strong>
                                <span class="small text-muted">{{ $r->created_at->translatedFormat('M d, Y') }} &middot; {{ $r->created_at->diffForHumans() }}</span>
                            </div>
                            @include('partials.stars',['value'=>$r->rating])
                            @if($r->comment)<p class="mb-0 mt-1">{{ $r->comment }}</p>@else<p class="mb-0 mt-1 text-muted fst-italic">{{ __('No comment') }}.</p>@endif
                        </div>
                    </div>
                </li>
            @empty <li class="list-group-item text-muted">{{ __('No reviews yet. Reviews appear here after a customer\'s job is completed') }}.</li> @endforelse
            </ul>
            <div class="card-body pb-0">{{ $reviews->fragment('reviews')->links() }}</div>
        </div>
    </div>
</div>
@endsection
