<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Labor-Finder')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background:#f6f7fb; }
        .navbar-brand i { color:#ffc107; }
        .stat-card { border:0; border-radius:.9rem; box-shadow:0 1px 6px rgba(0,0,0,.07); }
        .stat-card .display-6 { font-weight:700; }
        .card { border:0; box-shadow:0 1px 6px rgba(0,0,0,.06); border-radius:.9rem; }
        .avatar { position:relative; display:inline-flex; align-items:center; justify-content:center; flex:none; border-radius:50%; overflow:hidden; color:#fff; font-weight:600; vertical-align:middle; line-height:1; }
        .avatar img { position:absolute; inset:0; width:100%; height:100%; object-fit:cover; }
        .profile-cover { height:150px; background:linear-gradient(135deg,#212a3e 0%,#394867 60%,#ffc107 160%); }
        .avatar-ring { display:inline-block; border:5px solid #fff; border-radius:50%; background:#fff; box-shadow:0 1px 6px rgba(0,0,0,.15); }
        .hero { background:linear-gradient(135deg,#212a3e,#394867); color:#fff; border-radius:1rem; }
    </style>
</head>
<body>
@php($u = auth()->user())
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="{{ route('home') }}"><i class="bi bi-tools"></i> {{ __('Labor-Finder') }}</a>
        {{-- Language button: always visible at the top (also on phones) --}}
        <div class="ms-auto ms-lg-2 order-lg-last d-flex align-items-center gap-2">
            <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('Language') }}">
                @foreach(\App\Http\Middleware\SetLocale::SUPPORTED as $code => $label)
                    <a href="{{ route('lang.switch', $code) }}" class="btn {{ app()->getLocale() === $code ? 'btn-warning' : 'btn-outline-light' }}" @if(app()->getLocale() === $code) aria-current="true" @endif>{{ $label }}</a>
                @endforeach
            </div>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
        </div>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav me-auto">
                @auth
                    <li class="nav-item"><a class="nav-link" href="{{ route('dashboard') }}">{{ __('Dashboard') }}</a></li>
                    @if($u->isCustomer())
                        <li class="nav-item"><a class="nav-link" href="{{ route('workers.index') }}">{{ __('Find Workers') }}</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('customer.requests.index') }}">{{ __('My Requests') }}</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('customer.profile.show') }}">{{ __('My Profile') }}</a></li>
                    @elseif($u->isWorker())
                        <li class="nav-item"><a class="nav-link" href="{{ route('worker.profile.show') }}">{{ __('My Profile') }}</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('worker.requests.index') }}">{{ __('Job Requests') }}</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('worker.reviews.index') }}">{{ __('My Reviews') }}</a></li>
                    @elseif($u->isAdmin())
                        <li class="nav-item"><a class="nav-link" href="{{ route('admin.users.index') }}">{{ __('Users') }}</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('admin.workers.index') }}">{{ __('Workers') }}</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('admin.skills.index') }}">{{ __('Skills') }}</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('admin.requests.index') }}">{{ __('Job Requests') }}</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('admin.reviews.index') }}">{{ __('Reviews') }}</a></li>
                    @endif
                @endauth
            </ul>
            <ul class="navbar-nav align-items-lg-center">
                @auth
                    <li class="nav-item dropdown me-lg-2">
                        <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" role="button" data-bs-toggle="dropdown">
                            @include('partials.avatar', ['user' => $u, 'size' => 28])
                            <span class="small">{{ $u->name }}</span> <span class="badge text-bg-secondary">{{ \App\Support\Labels::role($u->role) }}</span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            @if($u->isWorker())<li><a class="dropdown-item" href="{{ route('worker.profile.show') }}"><i class="bi bi-person-badge"></i> {{ __('My profile') }}</a></li>
                            @elseif($u->isCustomer())<li><a class="dropdown-item" href="{{ route('customer.profile.show') }}"><i class="bi bi-person-badge"></i> {{ __('My profile') }}</a></li>@endif
                            <li><a class="dropdown-item" href="{{ route('account.edit') }}"><i class="bi bi-gear"></i> {{ __('Account settings & photo') }}</a></li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button class="btn btn-sm btn-outline-light">{{ __('Logout') }}</button>
                        </form>
                    </li>
                @else
                    <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">{{ __('Login') }}</a></li>
                    <li class="nav-item"><a class="btn btn-sm btn-warning ms-lg-2" href="{{ route('register') }}">{{ __('Register') }}</a></li>
                @endauth
            </ul>
        </div>
    </div>
</nav>

<main class="container pb-5">
    @if(session('success')) <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div> @endif
    @if(session('error'))   <div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div> @endif
    @if($errors->any())
        <div class="alert alert-danger"><strong>{{ __('Please fix the following') }}:</strong>
            <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif
    @yield('content')
</main>
<footer class="text-center text-muted small pb-4">{{ __('Labor-Finder · Laravel + PostgreSQL (Supabase)') }}</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
