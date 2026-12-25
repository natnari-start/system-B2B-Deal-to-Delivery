@extends('layouts.admin')

@section('title', $t['title'])

@section('content')
<div class="guide-layout">
    <aside class="guide-side d-none d-lg-block" aria-label="หัวข้อทั้งหมด">
        @foreach ($groups as $g)<div class="guide-side-group">{{ $g['label'] }}</div>@foreach ($g['items'] as $x)<a href="{{ route('guide.show', $x['key']) }}" class="{{ $x['key'] === $t['key'] ? 'is-active' : '' }}" @if ($x['key'] === $t['key']) aria-current="page" @endif><i class="bi bi-{{ $x['icon'] }}" aria-hidden="true"></i><span>{{ $x['title'] }}</span></a>@endforeach @endforeach
    </aside>
    <div class="min-w-0">
        <div class="d-lg-none mb-3 d-print-none ux-field"><label for="guideJump">ไปหัวข้ออื่น</label><select id="guideJump" class="form-select" onchange="location.href = this.value">@foreach ($groups as $g)<optgroup label="{{ $g['label'] }}">@foreach ($g['items'] as $x)<option value="{{ route('guide.show', $x['key']) }}" @selected($x['key'] === $t['key'])>{{ $x['title'] }}</option>@endforeach</optgroup>@endforeach</select></div>
        <article class="card guide-article">
            <header class="guide-article-head"><span class="guide-ico"><i class="bi bi-{{ $t['icon'] }}" aria-hidden="true"></i></span><div class="min-w-0 flex-grow-1"><h1>{{ $t['title'] }}</h1><p>{{ $t['sub'] }}</p></div><button type="button" class="btn btn-soft d-print-none" onclick="window.print()"><i class="bi bi-printer" aria-hidden="true"></i>พิมพ์</button></header>
            <div class="guide-roles"><i class="bi bi-person-check" aria-hidden="true"></i><span>ใช้ได้กับ</span>@forelse ($roles as $r)<x-ui.pill tone="info">{{ $r }}</x-ui.pill>@empty<x-ui.pill tone="info">ทุกคน</x-ui.pill>@endforelse</div>
            <nav class="guide-toc" id="guideToc" aria-label="ในหัวข้อนี้" hidden><strong>ในหัวข้อนี้</strong><ol></ol></nav>
            <div class="guide-body" id="guideBody">@include('guide.topics.'.$t['key'])</div>
        </article>
        <nav class="guide-pager d-print-none" aria-label="หัวข้อก่อนหน้าและถัดไป">
            @if ($prev)<a href="{{ route('guide.show', $prev['key']) }}"><small><i class="bi bi-arrow-left" aria-hidden="true"></i> ก่อนหน้า</small><strong>{{ $prev['title'] }}</strong></a>@else<span></span>@endif
            @if ($next)<a href="{{ route('guide.show', $next['key']) }}" class="text-end"><small>ถัดไป <i class="bi bi-arrow-right" aria-hidden="true"></i></small><strong>{{ $next['title'] }}</strong></a>@endif
        </nav>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function (d) {
    var h = d.querySelectorAll('#guideBody h2'), ol = d.querySelector('#guideToc ol'); if (h.length < 3) return;
    [].forEach.call(h, function (x, i) { x.id = 'sec-' + (i + 1); var li = d.createElement('li'), a = d.createElement('a'); a.href = '#' + x.id; a.textContent = x.textContent; li.appendChild(a); ol.appendChild(li); });
    d.getElementById('guideToc').hidden = false;
})(document);
</script>
@endpush
