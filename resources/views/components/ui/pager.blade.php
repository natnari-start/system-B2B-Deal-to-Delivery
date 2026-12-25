@props(['page', 'unit' => 'รายการ', 'sizes' => [10, 20, 50, 100]])
{{-- แบ่งหน้า: <x-ui.pager :page="$rows" unit="ราย" /> ใช้กับผลของ ->paginate() --}}
@php
    $page->withQueryString();
    $p = $page->currentPage();
    $last = max(1, $page->lastPage());
    $list = [];
    for ($i = 1; $i <= $last; $i++) {
        if ($i === 1 || $i === $last || abs($i - $p) <= 1 || ($p <= 3 && $i <= 4)) {
            $list[] = $i;
        } elseif (end($list) !== 0) {
            $list[] = 0;
        }
    }
@endphp
<div class="ui-pager">
    <span>แสดง</span>
    <select class="form-select" data-ux-per aria-label="จำนวนต่อหน้า">
        @foreach ($sizes as $s)<option value="{{ $s }}" @selected($s === $page->perPage())>{{ $s }} รายการ</option>@endforeach
    </select>
    <span>{{ number_format((int) $page->firstItem()) }} ถึง {{ number_format((int) $page->lastItem()) }} จาก {{ number_format($page->total()) }} {{ $unit }}</span>
    <div class="pages">
        @if ($p > 1)<a href="{{ $page->url($p - 1) }}" rel="prev" aria-label="หน้าก่อนหน้า"><i class="bi bi-chevron-left" aria-hidden="true"></i></a>@else<span class="is-off" aria-hidden="true"><i class="bi bi-chevron-left"></i></span>@endif
        @foreach ($list as $n)
            @if ($n === 0)<span>…</span>@else<a href="{{ $page->url($n) }}" @class(['is-active' => $n === $p]) @if ($n === $p) aria-current="page" @endif>{{ $n }}</a>@endif
        @endforeach
        @if ($p < $last)<a href="{{ $page->url($p + 1) }}" rel="next" aria-label="หน้าถัดไป"><i class="bi bi-chevron-right" aria-hidden="true"></i></a>@else<span class="is-off" aria-hidden="true"><i class="bi bi-chevron-right"></i></span>@endif
    </div>
</div>
