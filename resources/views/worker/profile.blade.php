@extends('layouts.app')
@section('title', __('Worker Profile'))
@section('content')
@php($admin = $adminMode ?? false)
<div class="row justify-content-center"><div class="col-lg-8"><div class="card p-4">
    <h4 class="mb-3">{{ $admin ? __('Edit worker').': '.$profile->user->name : __('My worker profile') }}</h4>
    @unless($admin)
        <div class="d-flex align-items-center gap-3 mb-3">
            @include('partials.avatar', ['user' => auth()->user(), 'size' => 64])
            <div><button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#photoModal"><i class="bi bi-camera"></i> {{ auth()->user()->hasPhoto() ? __('Change photo') : __('Add a photo') }}</button>
                <div class="small text-muted">{{ __('Customers see this photo so they know who is coming') }}.</div></div>
        </div>
        @include('partials.photo-modal', ['user' => auth()->user()])
    @endunless
    <form method="POST" action="{{ $action }}">@csrf @method('PUT')
        <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">{{ __('Phone') }} *</label><input name="phone" value="{{ old('phone', $profile->phone) }}" class="form-control @error('phone') is-invalid @enderror"></div>
            <div class="col-md-6 mb-3"><label class="form-label">{{ __('Service location (municipality)') }} *</label><input name="location" value="{{ old('location', $profile->location) }}" class="form-control @error('location') is-invalid @enderror"></div>
        </div>
        <div class="mb-3"><label class="form-label">{{ __('Address') }}</label><input name="address" value="{{ old('address', $profile->address) }}" class="form-control"></div>
        <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">{{ __('Years of experience') }} *</label><input type="number" min="0" max="70" name="experience" value="{{ old('experience', $profile->experience) }}" class="form-control"></div>
            <div class="col-md-6 mb-3"><label class="form-label">{{ __('Availability') }} *</label>
                <select name="availability" class="form-select">@foreach(\App\Models\WorkerProfile::AVAILABILITY as $a)<option value="{{ $a }}" @selected(old('availability', $profile->availability) === $a)>{{ \App\Support\Labels::availability($a) }}</option>@endforeach</select></div>
        </div>
        <div class="mb-3"><label class="form-label">{{ __('Description') }}</label><textarea name="description" rows="4" class="form-control">{{ old('description', $profile->description) }}</textarea></div>
        <div class="mb-3"><label class="form-label">{{ __('Skills / services offered') }}</label>
            <div class="row">
                @php($chosen = old('skills', $selected))
                @foreach($skills as $s)
                    <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="skills[]" value="{{ $s->id }}" id="s{{ $s->id }}" @checked(in_array($s->id, $chosen))><label class="form-check-label" for="s{{ $s->id }}">{{ __($s->skill_name) }}</label></div></div>
                @endforeach
            </div>
        </div>
        <button class="btn btn-primary">{{ __('Save profile') }}</button>
        <a href="{{ $admin ? route('admin.workers.index') : route('worker.profile.show') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a>
    </form>
</div></div></div>
@endsection
