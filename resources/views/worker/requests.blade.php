@extends('layouts.app')
@section('title', __('Job Requests'))
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">{{ __('Incoming job requests') }}</h3>
    <form method="GET"><select name="status" class="form-select" onchange="this.form.submit()"><option value="">{{ __('All statuses') }}</option>
        @foreach(\App\Models\JobRequest::STATUSES as $s)<option value="{{ $s }}" @selected($status === $s)>{{ \App\Support\Labels::status($s) }}</option>@endforeach</select></form>
</div>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>#</th><th>{{ __('Customer') }}</th><th>{{ __('Service') }}</th><th>{{ __('Details') }}</th><th>{{ __('Date') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Action') }}</th></tr></thead>
    <tbody>
    @forelse($requests as $r)
        <tr>
            <td>{{ $r->id }}</td><td><div class="d-flex align-items-center gap-2">@include('partials.avatar', ['user' => $r->customer, 'size' => 40, 'zoom' => true])<span>{{ $r->customer->name }}</span></div></td><td>{{ __($r->skill?->skill_name ?? '—') }}</td>
            <td style="max-width:320px"><div>{{ $r->description }}</div><div class="small text-muted"><i class="bi bi-geo-alt"></i> {{ $r->location }}</div></td>
            <td>{{ $r->preferred_date->translatedFormat('M d, Y') }}</td>
            <td>@include('partials.status',['status'=>$r->status])
                @if($r->worker_note)<div class="small mt-1 {{ $r->status === 'rejected' ? 'text-danger' : 'text-muted' }}"><i class="bi bi-chat-left-text"></i> {{ __('Your note') }}: {{ $r->worker_note }}</div>@endif
            </td>
            <td class="text-end">
                @php($next = \App\Models\JobRequest::WORKER_TRANSITIONS[$r->status] ?? [])
                @foreach($next as $n)
                    @if(in_array($n, ['accepted','rejected']))
                        <button type="button" class="btn btn-sm btn-{{ $n === 'rejected' ? 'outline-danger' : 'success' }}"
                                data-bs-toggle="modal" data-bs-target="#respondModal"
                                data-action="{{ route('worker.requests.update', $r) }}" data-status="{{ $n }}" data-job="{{ $r->id }}">
                            {{ $n === 'rejected' ? __('Reject') : __('Accept') }}</button>
                    @else
                        <form method="POST" action="{{ route('worker.requests.update', $r) }}" class="d-inline">@csrf @method('PATCH')
                            <input type="hidden" name="status" value="{{ $n }}">
                            <button class="btn btn-sm btn-success">{{ ['in_progress'=>__('Start work'),'completed'=>__('Mark completed')][$n] }}</button>
                        </form>
                    @endif
                @endforeach
                @if(empty($next)) <span class="text-muted small">—</span> @endif
            </td>
        </tr>
    @empty <tr><td colspan="7" class="text-center text-muted py-4">{{ __('No job requests found') }}.</td></tr> @endforelse
    </tbody></table></div></div>
<div class="mt-3">{{ $requests->links() }}</div>

{{-- One shared dialog for Accept (optional message) and Reject (reason required) --}}
<div class="modal fade" id="respondModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog"><form method="POST" id="respondForm" class="modal-content">@csrf @method('PATCH')
        <input type="hidden" name="status" id="respondStatus">
        <div class="modal-header"><h5 class="modal-title" id="respondTitle"></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <p class="small text-muted mb-2" id="respondHint"></p>
            <label class="form-label fw-semibold" id="respondLabel" for="respondNote"></label>
            <textarea name="worker_note" id="respondNote" rows="4" maxlength="500" class="form-control"></textarea>
            <div class="form-text">{{ __('Maximum 500 characters') }}.</div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
            <button class="btn" id="respondSubmit"></button>
        </div>
    </form></div>
</div>
<script>
var T = {{ \Illuminate\Support\Js::from([
    'reject' => __('Reject request'), 'accept' => __('Accept request'),
    'rejectHint' => __('The customer will see your reason.'),
    'acceptHint' => __('The customer will be notified that you accepted. You may add a message (for example, your arrival time).'),
    'rejectLabel' => __('Reason for rejecting').' *', 'acceptLabel' => __('Message to the customer (optional)'),
    'rejectPlaceholder' => __('e.g. I am fully booked on that date.'), 'acceptPlaceholder' => __('e.g. I can come at 9 AM.'),
]) }};
document.getElementById('respondModal').addEventListener('show.bs.modal', function (e) {
    var b = e.relatedTarget, reject = b.dataset.status === 'rejected';
    document.getElementById('respondForm').action = b.dataset.action;
    document.getElementById('respondStatus').value = b.dataset.status;
    document.getElementById('respondTitle').textContent = (reject ? T.reject : T.accept) + ' #' + b.dataset.job;
    document.getElementById('respondHint').textContent = reject ? T.rejectHint : T.acceptHint;
    document.getElementById('respondLabel').textContent = reject ? T.rejectLabel : T.acceptLabel;
    var note = document.getElementById('respondNote');
    note.value = ''; note.required = reject; note.minLength = reject ? 5 : 0;
    note.placeholder = reject ? T.rejectPlaceholder : T.acceptPlaceholder;
    var btn = document.getElementById('respondSubmit');
    btn.textContent = reject ? T.reject : T.accept;
    btn.className = 'btn ' + (reject ? 'btn-danger' : 'btn-success');
});
</script>
@endsection
