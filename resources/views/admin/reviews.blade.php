@extends('layouts.app')
@section('title', __('Reviews'))
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">{{ __('Reviews & ratings') }}</h3>
    <form method="GET"><select name="rating" class="form-select" onchange="this.form.submit()"><option value="">{{ __('All ratings') }}</option>@for($i=5;$i>=1;$i--)<option value="{{ $i }}" @selected($rating == $i)>{{ trans_choice('{1} :count star|[2,*] :count stars', $i) }}</option>@endfor</select></form>
</div>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>#</th><th>{{ __('Customer') }}</th><th>{{ __('Worker') }}</th><th>{{ __('Rating') }}</th><th>{{ __('Comment') }}</th><th>{{ __('Date') }}</th><th></th></tr></thead>
    <tbody>
    @forelse($reviews as $r)
        <tr><td>{{ $r->id }}</td><td>{{ $r->customer->name }}</td><td>{{ $r->worker->user->name }}</td><td>@include('partials.stars',['value'=>$r->rating])</td><td style="max-width:300px">{{ $r->comment }}</td><td>{{ $r->created_at->translatedFormat('M d, Y') }}</td>
            <td class="text-end"><form method="POST" action="{{ route('admin.reviews.destroy', $r) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('Remove this review?')) }})">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></td></tr>
    @empty <tr><td colspan="7" class="text-center text-muted py-4">{{ __('No reviews yet') }}.</td></tr> @endforelse
    </tbody></table></div></div>
<div class="mt-3">{{ $reviews->links() }}</div>
@endsection
