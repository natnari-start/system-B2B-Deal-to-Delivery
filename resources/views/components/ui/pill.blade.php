@props(['tone' => 'muted', 'icon' => null, 'map' => null, 'status' => null])
{{-- ป้ายสถานะ: <x-ui.pill map="payment" :status="$bill->status" /> หรือ <x-ui.pill tone="info" icon="clock">รอส่ง</x-ui.pill> --}}
@php
    $text = null;
    if ($map !== null) {
        [$tone, $text, $icon] = \App\Support\Ui\Status::get($map, $status);
    }
@endphp
<span {{ $attributes->class(['ui-pill', 't-'.$tone]) }}>@if ($icon)<i class="bi bi-{{ $icon }}" aria-hidden="true"></i>@endif{{ $text ?? $slot }}</span>
