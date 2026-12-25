@props(['title', 'icon' => 'grid', 'sub' => ''])
{{-- หัวหน้า: <x-ui.head title="ลูกค้า" icon="people" sub="รายชื่อและยอดค้าง">ปุ่มชิดขวา</x-ui.head> ปุ่มเพิ่มใส่ class ux-hide-m แล้วใช้ x-ui.fab บนมือถือ --}}
<div {{ $attributes->class(['ui-head']) }}>
    <span class="ui-head-ico"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i></span>
    <div class="ui-head-text">
        <h1>{{ $title }}</h1>
        @if ($sub !== '')<p class="sub">{{ $sub }}</p>@endif
    </div>
    @if (trim($slot) !== '')<div class="ui-head-tools">{{ $slot }}</div>@endif
</div>
