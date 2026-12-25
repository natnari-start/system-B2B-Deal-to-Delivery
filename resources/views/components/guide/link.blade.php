@props(['to'])
@if (\App\Support\Guide::can($to))<a href="{{ route('guide.show', $to) }}" class="guide-link">{{ $slot }}</a>@else<span>{{ $slot }}</span>@endif
