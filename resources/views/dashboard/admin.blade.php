@extends('layouts.app')
@section('title', 'Admin Dashboard')
@section('content')
<h3 class="mb-3">Admin Dashboard</h3>
<div class="row g-3 mb-4">
    @foreach([['Total users',$totalUsers,'bi-people','primary'],['Workers',$totalWorkers,'bi-tools','success'],['Customers',$totalCustomers,'bi-person','info'],['Job requests',$totalRequests,'bi-clipboard-check','warning'],['Completed jobs',$completedJobs,'bi-check-circle','success']] as [$label,$val,$icon,$color])
        <div class="col-6 col-lg"><div class="card stat-card p-3"><div class="text-muted small"><i class="bi {{ $icon }} text-{{ $color }}"></i> {{ $label }}</div><div class="display-6">{{ $val }}</div></div></div>
    @endforeach
</div>
<div class="card"><div class="card-header bg-white fw-semibold">Recent job requests</div>
<div class="table-responsive"><table class="table table-hover mb-0 align-middle">
    <thead><tr><th>#</th><th>Customer</th><th>Worker</th><th>Service</th><th>Date</th><th>Status</th></tr></thead>
    <tbody>
    @forelse($recent as $r)
        <tr><td>{{ $r->id }}</td><td>{{ $r->customer->name }}</td><td>{{ $r->worker->user->name }}</td><td>{{ $r->skill?->skill_name ?? '—' }}</td><td>{{ $r->preferred_date->format('M d, Y') }}</td><td>@include('partials.status',['status'=>$r->status])</td></tr>
    @empty <tr><td colspan="6" class="text-center text-muted py-3">No job requests yet.</td></tr> @endforelse
    </tbody></table></div></div>
@endsection
