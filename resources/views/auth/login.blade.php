@extends('layouts.app')
@section('title', __('Login'))
@section('content')
<div class="row justify-content-center"><div class="col-md-5">
    <div class="card p-4">
        <h3 class="mb-3">{{ __('Login') }}</h3>
        <form method="POST" action="{{ url('/login') }}">@csrf
            <div class="mb-3"><label class="form-label">{{ __('Email') }}</label>
                <input type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus></div>
            <div class="mb-3"><label class="form-label">{{ __('Password') }}</label>
                <input type="password" name="password" class="form-control" required></div>
            <div class="form-check mb-3"><input type="checkbox" name="remember" value="1" class="form-check-input" id="r"><label class="form-check-label" for="r">{{ __('Remember me') }}</label></div>
            <button class="btn btn-primary w-100">{{ __('Login') }}</button>
        </form>
        <p class="mt-3 mb-0 small">{{ __('No account') }}? <a href="{{ route('register') }}">{{ __('Register') }}</a></p>
        @env('local')
            <hr><p class="small text-muted mb-0">{{ __('Seeded demo logins (password') }} <code>{{ __('password') }}</code>): {{ __('admin@laborfinder.test, customer@laborfinder.test, worker@laborfinder.test') }}</p>
        @endenv
    </div>
</div></div>
@endsection
