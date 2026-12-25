@props(['icon' => 'inbox', 'title', 'text' => ''])
{{-- หน้าว่าง: บอกว่าทำอะไรต่อ และมีปุ่มเพิ่มรายการแรกใน slot --}}
<div {{ $attributes->class(['ux-empty']) }}>
    <span class="pic"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i></span>
    <b>{{ $title }}</b>
    @if ($text !== '')<p>{{ $text }}</p>@endif
    @if (trim($slot) !== '')<div class="act">{{ $slot }}</div>@endif
</div>
