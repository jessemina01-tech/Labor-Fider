@extends('layouts.app')
@section('title', __('Job requests'))
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">{{ __('All job requests') }}</h3>
    <form method="GET"><select name="status" class="form-select" onchange="this.form.submit()"><option value="">{{ __('All statuses') }}</option>@foreach(\App\Models\JobRequest::STATUSES as $s)<option value="{{ $s }}" @selected($status === $s)>{{ \App\Support\Labels::status($s) }}</option>@endforeach</select></form>
</div>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>#</th><th>{{ __('Customer') }}</th><th>{{ __('Worker') }}</th><th>{{ __('Service') }}</th><th>{{ __('Date') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Actions') }}</th></tr></thead>
    <tbody>
    @forelse($requests as $r)
        <tr><td>{{ $r->id }}</td><td>{{ $r->customer->name }}</td><td>{{ $r->worker->user->name }}</td><td>{{ __($r->skill?->skill_name ?? '—') }}</td><td>{{ $r->preferred_date->translatedFormat('M d, Y') }}</td><td>@include('partials.status',['status'=>$r->status])@if($r->worker_note)<div class="small text-muted" style="max-width:220px">{{ \Illuminate\Support\Str::limit($r->worker_note, 70) }}</div>@endif</td>
            <td class="text-end text-nowrap">
                <form method="POST" action="{{ route('admin.requests.update', $r) }}" class="d-inline-flex gap-1">@csrf @method('PATCH')
                    <select name="status" class="form-select form-select-sm">@foreach(\App\Models\JobRequest::STATUSES as $s)<option value="{{ $s }}" @selected($r->status === $s)>{{ \App\Support\Labels::status($s) }}</option>@endforeach</select>
                    <button class="btn btn-sm btn-outline-primary">{{ __('Set') }}</button></form>
                <form method="POST" action="{{ route('admin.requests.destroy', $r) }}" class="d-inline" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('Delete this request?')) }})">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
            </td></tr>
    @empty <tr><td colspan="7" class="text-center text-muted py-4">{{ __('No job requests found') }}.</td></tr> @endforelse
    </tbody></table></div></div>
<div class="mt-3">{{ $requests->links() }}</div>
@endsection
