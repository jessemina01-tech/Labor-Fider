@extends('layouts.app')
@section('title', __('Leave a review'))
@section('content')
<div class="row justify-content-center"><div class="col-lg-6"><div class="card p-4">
    <h4>{{ __('Review') }} {{ $job->worker->user->name }}</h4>
    <p class="text-muted small">{{ __($job->skill?->skill_name ?? 'Service') }} &middot; {{ $job->preferred_date->translatedFormat('M d, Y') }}</p>
    <form method="POST" action="{{ route('customer.reviews.store', $job) }}">@csrf
        <div class="mb-3"><label class="form-label">{{ __('Rating') }} *</label>
            <select name="rating" class="form-select" required><option value="">{{ __('Select') }}…</option>
                @foreach([5=>'5 – Excellent',4=>'4 – Good',3=>'3 – Okay',2=>'2 – Poor',1=>'1 – Terrible'] as $v=>$l)<option value="{{ $v }}" @selected(old('rating') == $v)>{{ $l }}</option>@endforeach</select></div>
        <div class="mb-3"><label class="form-label">{{ __('Comment') }}</label><textarea name="comment" rows="4" maxlength="1000" class="form-control">{{ old('comment') }}</textarea></div>
        <button class="btn btn-primary">{{ __('Submit review') }}</button>
        <a href="{{ route('customer.requests.index') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a>
    </form>
</div></div></div>
@endsection
