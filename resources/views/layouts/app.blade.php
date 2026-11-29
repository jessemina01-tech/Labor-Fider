<!doctype html>
<html lang="en">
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
        .hero { background:linear-gradient(135deg,#212a3e,#394867); color:#fff; border-radius:1rem; }
    </style>
</head>
<body>
@php($u = auth()->user())
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="{{ route('home') }}"><i class="bi bi-tools"></i> Labor-Finder</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav me-auto">
                @auth
                    <li class="nav-item"><a class="nav-link" href="{{ route('dashboard') }}">Dashboard</a></li>
                    @if($u->isCustomer())
                        <li class="nav-item"><a class="nav-link" href="{{ route('workers.index') }}">Find Workers</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('customer.requests.index') }}">My Requests</a></li>
                    @elseif($u->isWorker())
                        <li class="nav-item"><a class="nav-link" href="{{ route('worker.profile.edit') }}">My Profile</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('worker.requests.index') }}">Job Requests</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('worker.reviews.index') }}">My Reviews</a></li>
                    @elseif($u->isAdmin())
                        <li class="nav-item"><a class="nav-link" href="{{ route('admin.users.index') }}">Users</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('admin.workers.index') }}">Workers</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('admin.skills.index') }}">Skills</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('admin.requests.index') }}">Job Requests</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('admin.reviews.index') }}">Reviews</a></li>
                    @endif
                @endauth
            </ul>
            <ul class="navbar-nav align-items-lg-center">
                @auth
                    <li class="nav-item text-light me-3 small"><i class="bi bi-person-circle"></i> {{ $u->name }} <span class="badge text-bg-secondary">{{ $u->role }}</span></li>
                    <li class="nav-item">
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button class="btn btn-sm btn-outline-light">Logout</button>
                        </form>
                    </li>
                @else
                    <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Login</a></li>
                    <li class="nav-item"><a class="btn btn-sm btn-warning ms-lg-2" href="{{ route('register') }}">Register</a></li>
                @endauth
            </ul>
        </div>
    </div>
</nav>

<main class="container pb-5">
    @if(session('success')) <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div> @endif
    @if(session('error'))   <div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div> @endif
    @if($errors->any())
        <div class="alert alert-danger"><strong>Please fix the following:</strong>
            <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif
    @yield('content')
</main>
<footer class="text-center text-muted small pb-4">Labor-Finder &middot; Laravel + PostgreSQL (Supabase)</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
