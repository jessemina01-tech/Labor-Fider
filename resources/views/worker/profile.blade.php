@extends('layouts.app')
@section('title', 'Worker Profile')
@section('content')
@php($admin = $adminMode ?? false)
<div class="row justify-content-center"><div class="col-lg-8"><div class="card p-4">
    <h4 class="mb-3">{{ $admin ? 'Edit worker: '.$profile->user->name : 'My worker profile' }}</h4>
    <form method="POST" action="{{ $action }}">@csrf @method('PUT')
        <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">Phone *</label><input name="phone" value="{{ old('phone', $profile->phone) }}" class="form-control @error('phone') is-invalid @enderror"></div>
            <div class="col-md-6 mb-3"><label class="form-label">Service location (municipality) *</label><input name="location" value="{{ old('location', $profile->location) }}" class="form-control @error('location') is-invalid @enderror"></div>
        </div>
        <div class="mb-3"><label class="form-label">Address</label><input name="address" value="{{ old('address', $profile->address) }}" class="form-control"></div>
        <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">Years of experience *</label><input type="number" min="0" max="70" name="experience" value="{{ old('experience', $profile->experience) }}" class="form-control"></div>
            <div class="col-md-6 mb-3"><label class="form-label">Availability *</label>
                <select name="availability" class="form-select">@foreach(\App\Models\WorkerProfile::AVAILABILITY as $a)<option value="{{ $a }}" @selected(old('availability', $profile->availability) === $a)>{{ ucfirst($a) }}</option>@endforeach</select></div>
        </div>
        <div class="mb-3"><label class="form-label">Description</label><textarea name="description" rows="4" class="form-control">{{ old('description', $profile->description) }}</textarea></div>
        <div class="mb-3"><label class="form-label">Skills / services offered</label>
            <div class="row">
                @php($chosen = old('skills', $selected))
                @foreach($skills as $s)
                    <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" name="skills[]" value="{{ $s->id }}" id="s{{ $s->id }}" @checked(in_array($s->id, $chosen))><label class="form-check-label" for="s{{ $s->id }}">{{ $s->skill_name }}</label></div></div>
                @endforeach
            </div>
        </div>
        <button class="btn btn-primary">Save profile</button>
        <a href="{{ $admin ? route('admin.workers.index') : route('dashboard') }}" class="btn btn-outline-secondary">Cancel</a>
    </form>
</div></div></div>
@endsection
