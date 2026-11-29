@extends('layouts.app')
@section('title', 'Login')
@section('content')
<div class="row justify-content-center"><div class="col-md-5">
    <div class="card p-4">
        <h3 class="mb-3">Login</h3>
        <form method="POST" action="{{ url('/login') }}">@csrf
            <div class="mb-3"><label class="form-label">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus></div>
            <div class="mb-3"><label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required></div>
            <div class="form-check mb-3"><input type="checkbox" name="remember" value="1" class="form-check-input" id="r"><label class="form-check-label" for="r">Remember me</label></div>
            <button class="btn btn-primary w-100">Login</button>
        </form>
        <p class="mt-3 mb-0 small">No account? <a href="{{ route('register') }}">Register</a></p>
        @env('local')
            <hr><p class="small text-muted mb-0">Seeded demo logins (password <code>password</code>): admin@laborfinder.test, customer@laborfinder.test, worker@laborfinder.test</p>
        @endenv
    </div>
</div></div>
@endsection
