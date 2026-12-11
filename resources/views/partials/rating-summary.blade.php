@php
    // Usage: @include('partials.rating-summary', ['avg' => 4.5, 'count' => 12, 'distribution' => [5=>8,4=>3,3=>1,2=>0,1=>0]])
    $total = array_sum($distribution);
@endphp
<div class="d-flex align-items-center gap-4 flex-wrap">
    <div class="text-center">
        <div class="display-4 fw-bold lh-1">{{ $avg ? number_format((float) $avg, 1) : '–' }}</div>
        @include('partials.stars', ['value' => $avg])
        <div class="small text-muted">{{ trans_choice('{1} :count review|[0,*] :count reviews', $count) }}</div>
    </div>
    <div class="flex-grow-1" style="min-width:200px">
        @foreach($distribution as $star => $n)
            <div class="d-flex align-items-center gap-2 small mb-1">
                <span style="width:34px">{{ $star }} <i class="bi bi-star-fill text-warning"></i></span>
                <div class="progress flex-grow-1" style="height:8px"><div class="progress-bar bg-warning" style="width:{{ $total ? round($n / $total * 100) : 0 }}%"></div></div>
                <span class="text-muted" style="width:26px">{{ $n }}</span>
            </div>
        @endforeach
    </div>
</div>
