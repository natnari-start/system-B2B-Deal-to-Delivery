{{-- แถบความพร้อม 5 ข้อ --}}
<span class="dl-ready {{ $l->isReady() ? 'is-ok' : '' }}" role="img" aria-label="พร้อม {{ $l->score() }} จาก 5 ข้อ"><i style="width:{{ $l->score() * 20 }}%"></i></span><b class="num">{{ $l->score() }}/5</b>
