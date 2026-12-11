@extends('layouts.app')
@section('title', __('Dashboard'))
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">{{ __('Welcome') }}, {{ auth()->user()->name }}</h3>
    <a href="{{ route('workers.index') }}" class="btn btn-primary"><i class="bi bi-search"></i> {{ __('Find workers') }}</a>
</div>
@unless(auth()->user()->hasPhoto())
<div class="alert alert-info d-flex justify-content-between align-items-center"><span><i class="bi bi-camera"></i> {{ __('Add a profile photo so workers can identify you. It keeps everyone safe') }}.</span><a href="{{ route('account.edit') }}" class="btn btn-sm btn-primary">{{ __('Add photo') }}</a></div>
@endunless
@if($updates->isNotEmpty())
<div class="card mb-4"><div class="card-header bg-white fw-semibold"><i class="bi bi-bell"></i> {{ __('Updates on your requests') }} <span class="text-muted small">({{ __('last 7 days') }})</span></div>
    <ul class="list-group list-group-flush">
    @foreach($updates as $u)
        <li class="list-group-item d-flex justify-content-between align-items-start gap-2">
            <div>
                @if($u->status === 'rejected')
                    <span class="text-danger"><i class="bi bi-x-circle-fill"></i> {!! __(':name rejected request #:id (:service).', ['name' => '<strong>'.e($u->worker->user->name).'</strong>', 'id' => $u->id, 'service' => e(__($u->skill?->skill_name ?? 'Service'))]) !!}</span>
                    @if($u->worker_note)<div class="small text-muted">{{ __('Reason') }}: {{ $u->worker_note }}</div>@endif
                @else
                    <span class="text-success"><i class="bi bi-check-circle-fill"></i> {!! __(':name accepted request #:id (:service).', ['name' => '<strong>'.e($u->worker->user->name).'</strong>', 'id' => $u->id, 'service' => e(__($u->skill?->skill_name ?? 'Service'))]) !!}</span>
                    @if($u->worker_note)<div class="small text-muted">{{ __('Message') }}: {{ $u->worker_note }}</div>@endif
                @endif
                <div class="small text-muted">{{ $u->responded_at->diffForHumans() }}</div>
            </div>
            <a href="{{ route('customer.requests.show', $u) }}" class="btn btn-sm btn-outline-secondary">{{ __('View') }}</a>
        </li>
    @endforeach
    </ul></div>
@endif
<h5>{{ __('Available workers') }}</h5>
<div class="row g-3 mb-4">
    @forelse($workers as $w)
        <div class="col-md-4"><div class="card h-100 p-3">
            <div class="d-flex gap-2 align-items-center mb-1">@include('partials.avatar', ['user' => $w->user, 'size' => 44])
                <h6 class="mb-0"><a href="{{ route('workers.show', $w) }}" class="text-decoration-none">{{ $w->user->name }}</a></h6></div>
            <div class="small text-muted mb-1"><i class="bi bi-geo-alt"></i> {{ $w->location }} &middot; {{ trans_choice('{1} :count yr exp.|[0,*] :count yrs exp.', (int) $w->experience) }}</div>
            <div class="mb-2">@include('partials.stars',['value'=>$w->reviews_avg_rating,'count'=>$w->reviews_count])</div>
            <div>@foreach($w->skills as $s)<span class="badge text-bg-light border">{{ __($s->skill_name) }}</span> @endforeach</div>
        </div></div>
    @empty <p class="text-muted">{{ __('No workers are available right now') }}.</p> @endforelse
</div>
<h5>{{ __('My job request history') }}</h5>
@include('customer._requests_table', ['requests' => $requests])
@endsection
