@extends('layouts.app')
@section('title', 'Skills')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3"><h3 class="mb-0">Skills &amp; service categories</h3><a href="{{ route('admin.skills.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New skill</a></div>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>#</th><th>Skill</th><th>Description</th><th>Workers</th><th class="text-end">Actions</th></tr></thead>
    <tbody>
    @forelse($skills as $s)
        <tr><td>{{ $s->id }}</td><td class="fw-semibold">{{ $s->skill_name }}</td><td>{{ $s->description }}</td><td>{{ $s->workers_count }}</td>
            <td class="text-end text-nowrap"><a href="{{ route('admin.skills.edit', $s) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                <form method="POST" action="{{ route('admin.skills.destroy', $s) }}" class="d-inline" onsubmit="return confirm('Delete this skill? Workers lose it; past requests keep their record.')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
    @empty <tr><td colspan="5" class="text-center text-muted py-4">No skills yet.</td></tr> @endforelse
    </tbody></table></div></div>
<div class="mt-3">{{ $skills->links() }}</div>
@endsection
