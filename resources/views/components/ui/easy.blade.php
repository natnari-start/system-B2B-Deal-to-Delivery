@props(['items' => []])
{{-- หน้าแรกของโหมดง่าย แสดงเฉพาะเมื่อผู้ใช้เปิดโหมดง่าย: :items="[['label' => 'จัดงานใหม่', 'sub' => '', 'icon' => 'plus-lg', 'url' => route(...), 'n' => '3 งาน']]" --}}
<div class="ux-easy ux-easy-only">
    @foreach ($items as $x)
        @continue(! ($x['visible'] ?? true))
        <a href="{{ $x['url'] }}"><span class="ti"><i class="bi bi-{{ $x['icon'] }}" aria-hidden="true"></i></span><span><b>{{ $x['label'] }}</b>@if (! empty($x['sub']))<small>{{ $x['sub'] }}</small>@endif @if (! empty($x['n']))<br><span class="n">{{ $x['n'] }}</span>@endif</span></a>
    @endforeach
</div>
