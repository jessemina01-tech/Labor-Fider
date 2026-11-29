@extends('layouts.app')
@section('title', 'Job Requests')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Incoming job requests</h3>
    <form method="GET"><select name="status" class="form-select" onchange="this.form.submit()"><option value="">All statuses</option>
        @foreach(\App\Models\JobRequest::STATUSES as $s)<option value="{{ $s }}" @selected($status === $s)>{{ ucfirst(str_replace('_',' ',$s)) }}</option>@endforeach</select></form>
</div>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>#</th><th>Customer</th><th>Service</th><th>Details</th><th>Date</th><th>Status</th><th class="text-end">Action</th></tr></thead>
    <tbody>
    @forelse($requests as $r)
        <tr>
            <td>{{ $r->id }}</td><td>{{ $r->customer->name }}</td><td>{{ $r->skill?->skill_name ?? '—' }}</td>
            <td style="max-width:320px"><div>{{ $r->description }}</div><div class="small text-muted"><i class="bi bi-geo-alt"></i> {{ $r->location }}</div></td>
            <td>{{ $r->preferred_date->format('M d, Y') }}</td><td>@include('partials.status',['status'=>$r->status])</td>
            <td class="text-end">
                @php($next = \App\Models\JobRequest::WORKER_TRANSITIONS[$r->status] ?? [])
                @foreach($next as $n)
                    <form method="POST" action="{{ route('worker.requests.update', $r) }}" class="d-inline">@csrf @method('PATCH')
                        <input type="hidden" name="status" value="{{ $n }}">
                        <button class="btn btn-sm btn-{{ $n === 'rejected' ? 'outline-danger' : 'success' }}">{{ ['accepted'=>'Accept','rejected'=>'Reject','in_progress'=>'Start work','completed'=>'Mark completed'][$n] }}</button>
                    </form>
                @endforeach
                @if(empty($next)) <span class="text-muted small">—</span> @endif
            </td>
        </tr>
    @empty <tr><td colspan="7" class="text-center text-muted py-4">No job requests found.</td></tr> @endforelse
    </tbody></table></div></div>
<div class="mt-3">{{ $requests->links() }}</div>
@endsection
