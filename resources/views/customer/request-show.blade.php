@extends('layouts.app')
@section('title', __('Request').' #'.$job->id)
@section('content')
<div class="row justify-content-center"><div class="col-lg-8">
    <a href="{{ route('customer.requests.index') }}" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> {{ __('Back to my requests') }}</a>
    <div class="card p-4 mt-2">
        <div class="d-flex justify-content-between align-items-start mb-3">
            <h4 class="mb-0">{{ __('Request') }} #{{ $job->id }}</h4>@include('partials.status',['status'=>$job->status])
        </div>

        {{-- The worker's answer --}}
        @if(in_array($job->status, ['accepted','in_progress','completed']) && $job->responded_at)
            <div class="alert alert-success"><i class="bi bi-check-circle-fill"></i> {!! __(':name accepted your request on :date.', ['name' => '<strong>'.e($job->worker->user->name).'</strong>', 'date' => e($job->responded_at->translatedFormat('M d, Y g:i A'))]) !!}
                @if($job->worker_note)<div class="mt-1">{{ __('Message') }}: {{ $job->worker_note }}</div>@endif
                @if($job->worker->phone)<div class="mt-1"><i class="bi bi-telephone"></i> {{ __('Contact') }}: <strong>{{ $job->worker->phone }}</strong></div>@endif
            </div>
        @elseif($job->status === 'rejected')
            <div class="alert alert-danger"><i class="bi bi-x-circle-fill"></i> {!! $job->responded_at ? __(':name rejected your request on :date.', ['name' => '<strong>'.e($job->worker->user->name).'</strong>', 'date' => e($job->responded_at->translatedFormat('M d, Y g:i A'))]) : __(':name rejected your request.', ['name' => '<strong>'.e($job->worker->user->name).'</strong>']) !!}
                @if($job->worker_note)<div class="mt-1"><strong>{{ __('Reason') }}:</strong> {{ $job->worker_note }}</div>@endif
                <div class="mt-2"><a href="{{ route('workers.index') }}" class="btn btn-sm btn-outline-danger">{{ __('Find another worker') }}</a></div>
            </div>
        @elseif($job->status === 'pending')
            <div class="alert alert-warning mb-3"><i class="bi bi-hourglass-split"></i> {{ __('Waiting for :name to respond.', ['name' => $job->worker->user->name]) }}</div>
        @elseif($job->status === 'cancelled')
            <div class="alert alert-secondary mb-3">{{ __('You cancelled this request') }}.</div>
        @endif

        <dl class="row mb-0">
            <dt class="col-sm-4">{{ __('Worker') }}</dt><dd class="col-sm-8"><div class="d-flex align-items-center gap-3">@include('partials.avatar', ['user' => $job->worker->user, 'size' => 72, 'zoom' => true])<div><a href="{{ route('workers.show', $job->worker_id) }}" class="text-decoration-none fw-semibold">{{ $job->worker->user->name }}</a>@unless($job->worker->user->hasPhoto())<div class="small text-warning">{{ __('No profile photo yet') }}</div>@else<div class="small text-muted">{{ __('Click the photo to enlarge it') }}</div>@endunless</div></div></dd>
            <dt class="col-sm-4">{{ __('Service') }}</dt><dd class="col-sm-8">{{ __($job->skill?->skill_name ?? '—') }}</dd>
            <dt class="col-sm-4">{{ __('Job description') }}</dt><dd class="col-sm-8">{{ $job->description }}</dd>
            <dt class="col-sm-4">{{ __('Location') }}</dt><dd class="col-sm-8">{{ $job->location }}</dd>
            <dt class="col-sm-4">{{ __('Preferred date') }}</dt><dd class="col-sm-8">{{ $job->preferred_date->translatedFormat('F d, Y') }}</dd>
            <dt class="col-sm-4">{{ __('Submitted') }}</dt><dd class="col-sm-8">{{ $job->created_at->translatedFormat('M d, Y g:i A') }}</dd>
        </dl>

        <div class="mt-3 d-flex gap-2">
            @if($job->status === 'pending')
                <form method="POST" action="{{ route('customer.requests.cancel', $job) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('Cancel this request?')) }})">@csrf @method('PATCH')
                    <button class="btn btn-outline-danger">{{ __('Cancel request') }}</button></form>
            @elseif($job->status === 'completed' && ! $job->review)
                <a href="{{ route('customer.reviews.create', $job) }}" class="btn btn-warning">{{ __('Leave a review') }}</a>
            @elseif($job->review)
                <div>{{ __('Your rating') }}: @include('partials.stars',['value'=>$job->review->rating])</div>
            @endif
        </div>
    </div>
</div></div>
@endsection
