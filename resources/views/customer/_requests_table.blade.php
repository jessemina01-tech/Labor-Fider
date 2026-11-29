<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>#</th><th>Worker</th><th>Service</th><th>Preferred date</th><th>Status</th><th class="text-end">Action</th></tr></thead>
    <tbody>
    @forelse($requests as $r)
        <tr>
            <td>{{ $r->id }}</td>
            <td><a href="{{ route('workers.show', $r->worker_id) }}" class="text-decoration-none">{{ $r->worker->user->name }}</a></td>
            <td>{{ $r->skill?->skill_name ?? '—' }}</td>
            <td>{{ $r->preferred_date->format('M d, Y') }}</td>
            <td>@include('partials.status',['status'=>$r->status])</td>
            <td class="text-end">
                @if($r->status === 'pending')
                    <form method="POST" action="{{ route('customer.requests.cancel', $r) }}" class="d-inline" onsubmit="return confirm('Cancel this request?')">@csrf @method('PATCH')
                        <button class="btn btn-sm btn-outline-danger">Cancel</button></form>
                @elseif($r->status === 'completed' && ! $r->review)
                    <a href="{{ route('customer.reviews.create', $r) }}" class="btn btn-sm btn-warning">Leave a review</a>
                @elseif($r->review)
                    <span class="text-warning small">@include('partials.stars',['value'=>$r->review->rating])</span>
                @endif
            </td>
        </tr>
    @empty <tr><td colspan="6" class="text-center text-muted py-4">No job requests yet.</td></tr> @endforelse
    </tbody></table></div></div>
