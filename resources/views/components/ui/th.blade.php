@props(['sort' => null, 'col' => null])
{{-- หัวตาราง: sort = กดเรียงได้ (ชื่อที่ controller อนุญาต) col = ชื่อคอลัมน์ที่ผู้ใช้ซ่อนได้ และซ่อนเองเมื่อจอแคบ --}}
@php
    $ui = \App\Support\Ui\Ui::class;
    $on = $sort !== null && $ui::q('sort') === $sort;
    $desc = $on && $ui::q('dir') === 'desc';
    $next = ! $on ? ['sort' => $sort, 'dir' => 'asc'] : ($desc ? ['sort' => null, 'dir' => null] : ['sort' => $sort, 'dir' => 'desc']);
@endphp
<th {{ $attributes }} @if ($col !== null) data-col="{{ $col }}" @endif @if ($sort !== null) data-sort="{{ $sort }}" @endif @if ($on) aria-sort="{{ $desc ? 'descending' : 'ascending' }}" @endif>@if ($sort !== null)<a href="{{ $ui::url($next) }}">{{ $slot }}</a>@else{{ $slot }}@endif</th>
