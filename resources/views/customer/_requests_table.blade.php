<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>#</th><th>{{ __('Worker') }}</th><th>{{ __('Service') }}</th><th>{{ __('Preferred date') }}</th><th>{{ __('Status / worker\'s answer') }}</th><th class="text-end">{{ __('Action') }}</th></tr></thead>
    <tbody>
    @forelse($requests as $r)
        <tr>
            <td><a href="{{ route('customer.requests.show', $r) }}" class="text-decoration-none">#{{ $r->id }}</a></td>
            <td><div class="d-flex align-items-center gap-2">@include('partials.avatar', ['user' => $r->worker->user, 'size' => 34, 'zoom' => true])<a href="{{ route('workers.show', $r->worker_id) }}" class="text-decoration-none">{{ $r->worker->user->name }}</a></div></td>
            <td>{{ __($r->skill?->skill_name ?? '—') }}</td>
            <td>{{ $r->preferred_date->translatedFormat('M d, Y') }}</td>
            <td style="max-width:300px">
                @include('partials.status',['status'=>$r->status])
                @if($r->status === 'accepted' || $r->status === 'in_progress')
                    <div class="small text-success mt-1"><i class="bi bi-check-circle"></i> {{ $r->responded_at ? __(':name accepted your request on :date.', ['name' => $r->worker->user->name, 'date' => $r->responded_at->translatedFormat('M d, g:i A')]) : __(':name accepted your request.', ['name' => $r->worker->user->name]) }}</div>
                @elseif($r->status === 'rejected')
                    <div class="small text-danger mt-1"><i class="bi bi-x-circle"></i> {{ $r->responded_at ? __('Rejected by :name on :date.', ['name' => $r->worker->user->name, 'date' => $r->responded_at->translatedFormat('M d, g:i A')]) : __('Rejected by :name.', ['name' => $r->worker->user->name]) }}</div>
                @endif
                @if($r->worker_note)
                    <div class="small mt-1 {{ $r->status === 'rejected' ? 'text-danger' : 'text-muted' }}"><i class="bi bi-chat-left-text"></i> {{ $r->status === 'rejected' ? __('Reason') : __('Message') }}: {{ $r->worker_note }}</div>
                @endif
            </td>
            <td class="text-end text-nowrap">
                <a href="{{ route('customer.requests.show', $r) }}" class="btn btn-sm btn-outline-secondary">{{ __('Details') }}</a>
                @if($r->status === 'pending')
                    <form method="POST" action="{{ route('customer.requests.cancel', $r) }}" class="d-inline" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('Cancel this request?')) }})">@csrf @method('PATCH')
                        <button class="btn btn-sm btn-outline-danger">{{ __('Cancel') }}</button></form>
                @elseif($r->status === 'completed' && ! $r->review)
                    <a href="{{ route('customer.reviews.create', $r) }}" class="btn btn-sm btn-warning">{{ __('Leave a review') }}</a>
                @elseif($r->review)
                    <span class="text-warning small">@include('partials.stars',['value'=>$r->review->rating])</span>
                @endif
            </td>
        </tr>
    @empty <tr><td colspan="6" class="text-center text-muted py-4">{{ __('No job requests yet') }}.</td></tr> @endforelse
    </tbody></table></div></div>
