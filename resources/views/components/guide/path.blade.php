@props(['items'])
<span class="guide-path">@foreach ($items as $i)@if (! $loop->first)<i class="bi bi-chevron-right" aria-hidden="true"></i>@endif<span>{{ $i }}</span>@endforeach</span>
