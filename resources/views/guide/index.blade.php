@extends('layouts.admin')

@section('title', 'วิธีใช้')

@section('content')
<x-ui.head title="วิธีใช้" icon="book" :sub="'หัวข้อที่ตรงกับสิทธิ์ของ'.auth()->user()->roleLabel()" />
<div class="guide-search mb-3"><i class="bi bi-search" aria-hidden="true"></i><input type="search" class="form-control" data-guide-find placeholder="เช่น ลืมรหัสผ่าน เชิญสมาชิก สำรองข้อมูล" aria-label="ค้นหาในวิธีใช้" autocomplete="off"></div>
<x-ui.card :title="'แนะนำสำหรับ'.auth()->user()->roleLabel()" icon="signpost-2" class="mb-4" data-guide-path>
    <ol class="guide-path-list">@foreach ($path as $t)<li><a href="{{ route('guide.show', $t['key']) }}"><span class="step-no">{{ $loop->iteration }}</span><span class="min-w-0"><strong>{{ $t['title'] }}</strong><small>{{ $t['sub'] }}</small></span></a></li>@endforeach</ol>
</x-ui.card>
@foreach ($groups as $g)
    <section class="dl-rep" data-guide-group><h2><i class="bi bi-{{ $g['icon'] }} me-2" aria-hidden="true"></i>{{ $g['label'] }}</h2><div class="grid">
        @foreach ($g['items'] as $t)<div class="item" data-text="{{ $text[$t['key']] }}"><a href="{{ route('guide.show', $t['key']) }}" class="pe-3"><span class="ti tint-primary"><i class="bi bi-{{ $t['icon'] }}" aria-hidden="true"></i></span><span class="min-w-0"><b>{{ $t['title'] }}</b><small>{{ $t['sub'] }}</small></span></a></div>@endforeach
    </div></section>
@endforeach
<div data-guide-none hidden><x-ui.empty icon="search" title="ไม่พบหัวข้อที่ตรงกับคำค้น" text="ลองใช้คำสั้นลง หรือเลือกจากหัวข้อทั้งหมด" /></div>
@endsection

@push('scripts')
<script>
(function (d) {
    var i = d.querySelector('[data-guide-find]'), it = [].slice.call(d.querySelectorAll('[data-text]'));
    i.addEventListener('input', function () {
        var w = i.value.trim().toLowerCase().split(/\s+/).filter(Boolean), n = 0;
        it.forEach(function (x) { var ok = w.every(function (k) { return x.getAttribute('data-text').indexOf(k) >= 0; }); x.hidden = !ok; if (ok) n++; });
        [].forEach.call(d.querySelectorAll('[data-guide-group]'), function (g) { g.hidden = !g.querySelector('[data-text]:not([hidden])'); });
        d.querySelector('[data-guide-path]').hidden = w.length > 0; d.querySelector('[data-guide-none]').hidden = n > 0;
    });
})(document);
</script>
@endpush
