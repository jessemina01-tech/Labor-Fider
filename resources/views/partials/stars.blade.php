@php($v = $value === null ? null : round((float) $value, 1))
@if($v === null)
    <span class="text-muted small">{{ __('No ratings yet') }}</span>
@else
    <span class="text-warning">
        @for($i = 1; $i <= 5; $i++)<i class="bi {{ $v >= $i ? 'bi-star-fill' : ($v >= $i - 0.5 ? 'bi-star-half' : 'bi-star') }}"></i>@endfor
    </span>
    <span class="small fw-semibold">{{ number_format($v, 1) }}</span>
    @isset($count)<span class="text-muted small">({{ $count }})</span>@endisset
@endif
