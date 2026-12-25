@props(['fields' => []])
{{-- บอกว่ากรองอะไรอยู่ กดเอาออกทีละตัวได้ ใช้ $fields ชุดเดียวกับ x-ui.filter --}}
@php
    $ui = \App\Support\Ui\Ui::class;
    $on = [];
    foreach ($fields as $f) {
        $v = $ui::q($f['name']);
        if ($v === '') {
            continue;
        }
        $text = ($f['type'] ?? 'select') === 'date' ? $ui::date($v, 'long') : (collect($ui::opts($f['opts']))->firstWhere('value', $v)['label'] ?? $v);
        $on[] = [$f['name'], $f['label'].': '.$text];
    }
    if ($ui::q('q') !== '') {
        $on[] = ['q', 'คำค้น: '.$ui::q('q')];
    }
@endphp
@if ($on)
    <span class="lb">กรองอยู่</span>
    @foreach ($on as [$name, $text])
        <span class="ux-chip is-on">{{ $text }}<a class="x" href="{{ $ui::url([$name => null]) }}" aria-label="เอาตัวกรองนี้ออก"><i class="bi bi-x" aria-hidden="true"></i></a></span>
    @endforeach
    @if (count($on) > 1)<a class="ux-chip" href="{{ $ui::url(array_fill_keys(array_column($on, 0), null)) }}">ล้างทั้งหมด</a>@endif
@endif
