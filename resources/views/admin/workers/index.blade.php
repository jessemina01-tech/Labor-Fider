@extends('layouts.app')
@section('title', 'Worker profiles')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Worker profiles</h3>
    <form method="GET" class="d-flex gap-2"><input name="q" value="{{ $q }}" class="form-control" placeholder="Search name"><button class="btn btn-primary">Search</button></form>
</div>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>#</th><th>Worker</th><th>Location</th><th>Skills</th><th>Availability</th><th>Rating</th><th class="text-end">Actions</th></tr></thead>
    <tbody>
    @forelse($workers as $w)
        <tr>
            <td>{{ $w->id }}</td><td>{{ $w->user->name }}<div class="small text-muted">{{ $w->phone }}</div></td><td>{{ $w->location }}</td>
            <td>@foreach($w->skills as $s)<span class="badge text-bg-light border">{{ $s->skill_name }}</span> @endforeach</td>
            <td>{{ ucfirst($w->availability) }}</td><td>@include('partials.stars',['value'=>$w->reviews_avg_rating,'count'=>$w->reviews_count])</td>
            <td class="text-end text-nowrap">
                <a href="{{ route('admin.workers.edit', $w) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                <form method="POST" action="{{ route('admin.workers.destroy', $w) }}" class="d-inline" onsubmit="return confirm('Delete this worker profile?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form>
            </td>
        </tr>
    @empty <tr><td colspan="7" class="text-center text-muted py-4">No worker profiles found.</td></tr> @endforelse
    </tbody></table></div></div>
<div class="mt-3">{{ $workers->links() }}</div>
@endsection
