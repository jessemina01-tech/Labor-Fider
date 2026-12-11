@extends('layouts.app')
@section('title', $skill->exists ? __('Edit skill') : __('New skill'))
@section('content')
<div class="row justify-content-center"><div class="col-lg-6"><div class="card p-4">
    <h4 class="mb-3">{{ $skill->exists ? __('Edit skill') : __('New skill') }}</h4>
    <form method="POST" action="{{ $skill->exists ? route('admin.skills.update', $skill) : route('admin.skills.store') }}">@csrf @if($skill->exists) @method('PUT') @endif
        <div class="mb-3"><label class="form-label">{{ __('Skill name') }} *</label><input name="skill_name" value="{{ old('skill_name', $skill->skill_name) }}" class="form-control @error('skill_name') is-invalid @enderror" required maxlength="100"></div>
        <div class="mb-3"><label class="form-label">{{ __('Description') }}</label><textarea name="description" rows="3" class="form-control">{{ old('description', $skill->description) }}</textarea></div>
        <button class="btn btn-primary">{{ __('Save') }}</button> <a href="{{ route('admin.skills.index') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a>
    </form>
</div></div></div>
@endsection
