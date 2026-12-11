@extends('layouts.app')
@section('title', __('My Requests'))
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">{{ __('My job requests') }}</h3>
    <form method="GET"><select name="status" class="form-select" onchange="this.form.submit()"><option value="">{{ __('All statuses') }}</option>
        @foreach(\App\Models\JobRequest::STATUSES as $s)<option value="{{ $s }}" @selected($status === $s)>{{ \App\Support\Labels::status($s) }}</option>@endforeach</select></form>
</div>
@include('customer._requests_table', ['requests' => $requests])
<div class="mt-3">{{ $requests->links() }}</div>
@endsection
