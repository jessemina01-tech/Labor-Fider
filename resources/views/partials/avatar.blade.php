@php
    // Usage: @include('partials.avatar', ['user' => $u, 'size' => 48, 'zoom' => true, 'photo' => false])
    $size = $size ?? 40;
    $showPhoto = ($photo ?? true) && $user->photo_updated_at;
    $colors = ['#0d6efd', '#198754', '#6f42c1', '#d63384', '#fd7e14', '#20c997'];
@endphp
@if($showPhoto && ($zoom ?? false))<a href="{{ $user->photoUrl() }}" target="_blank" rel="noopener" title="{{ __('View photo of :name', ['name' => $user->name]) }}" class="text-decoration-none">@endif
<span class="avatar" style="width:{{ $size }}px;height:{{ $size }}px;font-size:{{ round($size * 0.4) }}px;background:{{ $colors[$user->id % 6] }}" title="{{ $user->name }}">{{ $user->initials() }}@if($showPhoto)<img src="{{ $user->photoUrl() }}" alt="{{ __('Photo of :name', ['name' => $user->name]) }}" loading="lazy" onerror="this.remove()">@endif</span>
@if($showPhoto && ($zoom ?? false))</a>@endif
