@extends('layouts.app')
@section('title', __('Register'))
@section('content')
<div class="row justify-content-center"><div class="col-md-6">
    <div class="card p-4">
        <h3 class="mb-3">{{ __('Create an account') }}</h3>
        <form method="POST" action="{{ url('/register') }}">@csrf
            <div class="mb-3"><label class="form-label">{{ __('I want to') }}</label>
                <select name="role" id="role" class="form-select" onchange="toggleWorker()">
                    <option value="customer" @selected(old('role','customer')==='customer')>{{ __('Hire workers (Customer)') }}</option>
                    <option value="worker" @selected(old('role')==='worker')>{{ __('Offer my services (Worker)') }}</option>
                </select></div>
            <div class="mb-3"><label class="form-label">{{ __('Full name') }}</label><input name="name" value="{{ old('name') }}" class="form-control" required></div>
            <div class="mb-3"><label class="form-label">{{ __('Email') }}</label><input type="email" name="email" value="{{ old('email') }}" class="form-control" required></div>
            <div class="row">
                <div class="col-md-6 mb-3"><label class="form-label">{{ __('Password') }}</label><input type="password" name="password" class="form-control" minlength="8" required></div>
                <div class="col-md-6 mb-3"><label class="form-label">{{ __('Confirm password') }}</label><input type="password" name="password_confirmation" class="form-control" required></div>
            </div>
            <div id="workerFields" style="display:none">
                <div class="row">
                    <div class="col-md-6 mb-3"><label class="form-label">{{ __('Phone') }}</label><input name="phone" value="{{ old('phone') }}" class="form-control"></div>
                    <div class="col-md-6 mb-3"><label class="form-label">{{ __('Municipality / City') }}</label><input name="location" value="{{ old('location') }}" class="form-control" placeholder="{{ __('e.g. Los Baños') }}"></div>
                </div>
                <p class="small text-muted">{{ __('You can add skills, experience and availability after registering') }}.</p>
            </div>
            <button class="btn btn-primary w-100">{{ __('Register') }}</button>
        </form>
        <p class="mt-3 mb-0 small">{{ __('Already registered') }}? <a href="{{ route('login') }}">{{ __('Login') }}</a></p>
    </div>
</div></div>
<script>
    function toggleWorker(){ document.getElementById('workerFields').style.display = document.getElementById('role').value === 'worker' ? 'block' : 'none'; }
    toggleWorker();
</script>
@endsection
