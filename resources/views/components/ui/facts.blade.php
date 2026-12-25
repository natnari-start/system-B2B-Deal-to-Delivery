@props(['items' => []])
{{-- ข้อมูลย่อ 2 คอลัมน์: <x-ui.facts :items="['เบอร์โทร' => $c->phone, 'กลุ่ม' => $c->grp]" /> --}}
<div {{ $attributes->class(['ui-facts']) }}>
    @foreach ($items as $label => $v)
        <div class="ui-fact"><span>{{ $label }}</span><strong>{{ $v === null || $v === '' ? '-' : $v }}</strong></div>
    @endforeach
</div>
