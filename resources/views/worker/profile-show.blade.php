@extends('layouts.app')
@section('title', __('My profile'))
@section('content')
{{-- ===== Header: cover, photo, name, headline ===== --}}
<div class="card overflow-hidden mb-3">
    <div class="profile-cover"></div>
    <div class="px-4 pb-4">
        <div class="d-flex justify-content-between align-items-end flex-wrap gap-2" style="margin-top:-72px">
            <div class="position-relative">
                <span class="avatar-ring">@include('partials.avatar', ['user' => $user, 'size' => 144, 'zoom' => true])</span>
                <button type="button" class="btn btn-light border rounded-circle position-absolute shadow-sm" style="right:2px;bottom:6px;width:38px;height:38px;padding:0"
                        data-bs-toggle="modal" data-bs-target="#photoModal" title="{{ $user->hasPhoto() ? __('Change photo') : __('Add a photo') }}"><i class="bi bi-camera-fill"></i></button>
            </div>
            <div class="d-flex gap-2 pt-5">
                <a href="{{ route('worker.profile.edit') }}" class="btn btn-primary"><i class="bi bi-pencil"></i> {{ __('Edit profile') }}</a>
                <a href="{{ route('account.edit') }}" class="btn btn-outline-secondary"><i class="bi bi-gear"></i> {{ __('Account settings') }}</a>
            </div>
        </div>
        <h3 class="mt-3 mb-0">{{ $user->name }}</h3>
        <div class="fs-6 text-muted">{{ $profile->skills->pluck('skill_name')->map(fn ($n) => __($n))->join(' · ') ?: __('Worker — add your skills so customers can find you') }}</div>
        <div class="mt-2 d-flex flex-wrap gap-3 small text-muted align-items-center">
            <span><i class="bi bi-geo-alt"></i> {{ $profile->location }}</span>
            <span><i class="bi bi-briefcase"></i> {{ trans_choice('{1} :count year of experience|[0,*] :count years of experience', (int) $profile->experience) }}</span>
            <span><i class="bi bi-calendar-check"></i> {{ __('Member since') }} {{ $user->created_at->translatedFormat('F Y') }}</span>
            <span class="badge text-bg-{{ ['available'=>'success','busy'=>'warning','unavailable'=>'secondary'][$profile->availability] }}">{{ \App\Support\Labels::availability($profile->availability) }}</span>
            <span>@include('partials.stars', ['value' => $avg, 'count' => $reviewCount])</span>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        {{-- Numbers --}}
        <div class="row g-3 mb-3">
            <div class="col-4"><div class="card stat-card p-3 text-center"><div class="text-muted small">{{ __('Completed jobs') }}</div><div class="display-6">{{ $completed }}</div></div></div>
            <div class="col-4"><div class="card stat-card p-3 text-center"><div class="text-muted small">{{ __('Pending requests') }}</div><div class="display-6">{{ $pending }}</div></div></div>
            <div class="col-4"><div class="card stat-card p-3 text-center"><div class="text-muted small">{{ __('Reviews') }}</div><div class="display-6">{{ $reviewCount }}</div></div></div>
        </div>

        <div class="card p-4 mb-3"><h5>{{ __('About') }}</h5>
            @if($profile->description)<p class="mb-0" style="white-space:pre-line">{{ $profile->description }}</p>
            @else<p class="text-muted mb-0">{{ __('You have not written an introduction yet') }}. <a href="{{ route('worker.profile.edit') }}">{{ __('Add one') }}</a> {{ __('so customers know what you can do') }}.</p>@endif
        </div>

        <div class="card p-4 mb-3"><h5>{{ __('Skills & services') }}</h5>
            <div>@forelse($profile->skills as $s)<span class="badge rounded-pill text-bg-primary fs-6 fw-normal me-1 mb-1">{{ __($s->skill_name) }}</span>@empty<span class="text-muted">{{ __('No skills added yet') }}. <a href="{{ route('worker.profile.edit') }}">{{ __('Add skills') }}</a>.</span>@endforelse</div>
        </div>

        <div class="card mb-3"><div class="card-header bg-white d-flex justify-content-between align-items-center"><span class="fw-semibold">{{ __('Latest reviews') }}</span><a href="{{ route('worker.reviews.index') }}" class="small text-decoration-none">{{ __('See all') }}</a></div>
            <ul class="list-group list-group-flush">
            @forelse($latestReviews as $r)
                <li class="list-group-item"><div class="d-flex gap-3">@include('partials.avatar', ['user' => $r->customer, 'size' => 36, 'photo' => false])
                    <div><strong>{{ $r->customer->shortName() }}</strong> <span class="small text-muted">{{ $r->created_at->diffForHumans() }}</span><div>@include('partials.stars', ['value' => $r->rating])</div>@if($r->comment)<div>{{ $r->comment }}</div>@endif</div></div></li>
            @empty<li class="list-group-item text-muted">{{ __('No reviews yet') }}.</li>@endforelse
            </ul>
        </div>
    </div>

    <div class="col-lg-4">
        {{-- Profile strength --}}
        <div class="card p-4 mb-3">
            <div class="d-flex justify-content-between"><h6 class="mb-2">{{ __('Profile strength') }}</h6><strong>{{ $strength }}%</strong></div>
            <div class="progress mb-3" style="height:8px"><div class="progress-bar bg-{{ $strength >= 80 ? 'success' : 'warning' }}" style="width:{{ $strength }}%"></div></div>
            <ul class="list-unstyled small mb-0">
                @foreach($checks as $label => $done)
                    <li class="mb-1">@if($done)<i class="bi bi-check-circle-fill text-success"></i> {{ $label }}@else<i class="bi bi-circle text-muted"></i> <span class="text-muted">{{ $label }}</span>@endif</li>
                @endforeach
            </ul>
        </div>

        {{-- Contact details --}}
        <div class="card p-4 mb-3" id="contact"><h6 class="mb-3">{{ __('Contact & account details') }}</h6>
            <dl class="mb-2 small">
                <dt>{{ __('Email (login)') }}</dt><dd>{{ $user->email }}</dd>
                <dt>{{ __('Phone') }}</dt><dd>{{ $profile->phone ?: '—' }}</dd>
                <dt>{{ __('Address') }}</dt><dd>{{ $profile->address ?: '—' }}</dd>
                <dt>{{ __('Service area') }}</dt><dd>{{ $profile->location }}</dd>
                <dt>{{ __('Account type') }}</dt><dd>{{ __('Worker') }}</dd>
                <dt>{{ __('Member since') }}</dt><dd class="mb-0">{{ $user->created_at->translatedFormat('F d, Y') }}</dd>
            </dl>
            <div class="small text-muted"><i class="bi bi-shield-lock"></i> {{ __('Customers see your phone number only after you accept their request') }}.</div>
        </div>
    </div>
</div>
@include('partials.photo-modal', ['user' => $user])
@endsection
