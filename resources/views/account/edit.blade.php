@extends('layouts.app')
@section('title', __('My account'))
@section('content')
<h3 class="mb-3">{{ __('My account') }}</h3>
<div class="row g-3">
    <div class="col-lg-5"><div class="card p-4 h-100">
        <h5>{{ __('Profile photo') }}</h5>
        <p class="small text-muted">{{ __('A clear photo of your face helps') }} {{ $user->isWorker() ? __('customers recognise the person who comes to their home') : __('workers know who they are serving') }}. {{ __('It makes everyone safer') }}.
            {{ $user->isWorker() ? __('Customers can see it on your profile and in their requests.') : __('Only you, administrators and workers you sent a request to can see it.') }}</p>
        <div class="text-center mb-3">@include('partials.avatar', ['user' => $user, 'size' => 140, 'zoom' => true])</div>
        <form method="POST" action="{{ route('account.photo.store') }}" enctype="multipart/form-data">@csrf
            <input type="file" name="photo" id="photo" accept="image/jpeg,image/png,image/webp" class="form-control mb-2 @error('photo') is-invalid @enderror" required>
            <div class="form-text mb-2">{{ __('JPG, PNG or WebP, at least 200 × 200 pixels, up to 8 MB. It is cropped to a square automatically') }}.</div>
            <div id="preview" class="text-center mb-2" style="display:none"><img id="previewImg" class="rounded-circle border" width="96" height="96" style="object-fit:cover" alt="{{ __('Preview') }}"><div class="small text-muted">{{ __('Preview (the final picture is cropped to a square)') }}</div></div>
            <button class="btn btn-primary">{{ $user->hasPhoto() ? __('Replace photo') : __('Upload photo') }}</button>
        </form>
        @if($user->hasPhoto())
            <form method="POST" action="{{ route('account.photo.destroy') }}" class="mt-2" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('Remove your profile photo?')) }})">@csrf @method('DELETE')
                <button class="btn btn-sm btn-outline-danger">{{ __('Remove photo') }}</button></form>
        @endif
    </div></div>

    <div class="col-lg-7">
        <div class="card p-4 mb-3">
            <h5>{{ __('Profile') }}</h5>
            <form method="POST" action="{{ route('account.update') }}">@csrf @method('PUT')
                <div class="mb-3"><label class="form-label">{{ __('Full name') }}</label><input name="name" value="{{ old('name', $user->name) }}" class="form-control" required maxlength="255"></div>
                <div class="mb-3"><label class="form-label">{{ __('Email') }}</label><input value="{{ $user->email }}" class="form-control" disabled><div class="form-text">{{ __('Your email is your login. Ask an administrator to change it') }}.</div></div>
                <button class="btn btn-primary">{{ __('Save name') }}</button>
            </form>
        </div>
        <div class="card p-4">
            <h5>{{ __('Change password') }}</h5>
            <form method="POST" action="{{ route('account.password') }}">@csrf @method('PUT')
                <div class="mb-3"><label class="form-label">{{ __('Current password') }}</label><input type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required></div>
                <div class="row">
                    <div class="col-md-6 mb-3"><label class="form-label">{{ __('New password') }}</label><input type="password" name="password" class="form-control" minlength="8" required></div>
                    <div class="col-md-6 mb-3"><label class="form-label">{{ __('Confirm new password') }}</label><input type="password" name="password_confirmation" class="form-control" required></div>
                </div>
                <button class="btn btn-outline-primary">{{ __('Change password') }}</button>
            </form>
        </div>
    </div>
</div>
<script>
document.getElementById('photo').addEventListener('change', function () {
    var f = this.files[0], box = document.getElementById('preview');
    if (!f) { box.style.display = 'none'; return; }
    document.getElementById('previewImg').src = URL.createObjectURL(f);
    box.style.display = 'block';
});
</script>
@endsection
