@extends('shop.layout')
@php $h1 = $here ?? ($q !== '' ? 'ผลค้นหา '.$q : (setting('web.title') ?: 'ระบบและบริการที่ช่วยให้ธุรกิจทำงานง่ายขึ้น')); $n = $items->total(); $me = \App\Support\Storefront::contact(); @endphp
@section('title', $h1)
@section('canonical', $cat ? url()->current() : route('shop.index'))
@if ($q !== '')@section('robots')<meta name="robots" content="noindex, follow">@endsection @endif
@if ($items->first()['photo'] ?? null)@section('image', $items->first()['photo'])@endif
@if ($first)@section('body', 'is-home')@endif
@section('content')
@if ($first)
<section class="sf-hero"><img class="bg" src="{{ \App\Support\Artwork::url('web') }}" alt="" width="1600" height="667" fetchpriority="high">
    <div class="sf-wrap"><div class="txt"><h1>@foreach (explode(' ', $h1) as $w)<span>{{ $w }}</span> @endforeach</h1><p>{{ setting('web.intro') ?: 'ดูรายละเอียดก่อนได้ ถูกใจแล้วฝากเบอร์ไว้ ทีมงานติดต่อกลับ' }}</p>
        <ul>@if ($n)<li><i class="bi bi-box-seam-fill" aria-hidden="true"></i>{{ number_format($n) }} รายการ</li>@endif @if ($me['hours'])<li><i class="bi bi-clock-fill" aria-hidden="true"></i>{{ $me['hours'] }}</li>@endif</ul></div></div>
</section>
@endif
<div class="sf-wrap">
    @if (! $first)<h1 class="sf-h1" style="padding-top:30px !important">{{ $h1 }}</h1>@endif
    <form class="sf-seek" method="GET" action="{{ route('shop.index') }}" role="search" data-clean @if (! $first) style="margin-top:18px" @endif><label class="q"><span>กำลังหาอะไร</span><input type="search" name="q" value="{{ $q }}" placeholder="เช่น ระบบจองคิว หรือปัญหาที่อยากแก้" maxlength="60" autocomplete="off"></label><button class="sf-btn is-go"><i class="bi bi-search" aria-hidden="true"></i>ค้นหา</button></form>
    @if (count($cats) > 1)<div class="sf-shelf"><div class="sf-strip" data-rail="ul"><ul aria-label="หมวด">@foreach ($cats as $x)<li><a class="sf-tile" href="{{ $x['id'] === $cat ? route('shop.index') : $x['url'] }}" @if ($x['id'] === $cat) aria-current="true" @endif><span class="ic" style="--a:{{ $x['tone'][0] }};--b:{{ $x['tone'][1] }}"><i class="bi bi-{{ $x['icon'] }}" aria-hidden="true"></i></span><span>{{ $x['name'] }}<small>{{ $x['n'] }} รายการ</small></span></a></li>@endforeach</ul></div></div>@endif
    @if ($pins)<section class="sf-feat">@foreach ($pins as $c)<article><div class="pic"><img src="{{ $c['photo'] }}" alt="{{ $c['name'] }}" @if (! $loop->first) loading="lazy" @endif></div><div class="txt">@if ($c['cat'])<span class="sf-badge is-ok">{{ $c['cat'] }}</span>@endif<h2>{{ $c['name'] }}</h2>@if ($c['teaser'])<p>{{ $c['teaser'] }}</p>@endif @if ($c['price'])<span class="sf-price">{{ $c['price'] }}</span>@endif<a class="sf-btn is-go" href="{{ $c['url'] }}">ดูรายละเอียด<i class="bi bi-arrow-right" aria-hidden="true"></i></a></div></article>@endforeach</section>@endif
    @if ($first && $n > count($pins))<div class="sf-head2"><h2>สินค้าและบริการทั้งหมด</h2><p>กดเพื่อดูว่าทำอะไรได้ และเหมาะกับใคร</p></div>@endif
    @if (! $n)
        <div class="sf-empty"><h2>{{ $first ? 'กำลังเตรียมรายการ' : 'ยังไม่มีรายการที่ตรงกัน' }}</h2><p>{{ $first ? 'ฝากเรื่องที่อยากให้ช่วยไว้ได้ ทีมงานติดต่อกลับ' : 'ลองคำอื่น หรือบอกปัญหาที่อยากแก้ให้ทีมงานช่วยหา' }}</p><a class="sf-btn is-go" href="{{ $first ? route('shop.contact') : route('shop.index') }}">{{ $first ? 'ติดต่อเรา' : 'ดูทั้งหมด' }}</a> @unless ($first)<a class="sf-btn" href="{{ route('shop.contact') }}">ติดต่อเรา</a>@endunless</div>
    @elseif (! $first || $n > count($pins))
        <div class="sf-items is-grid" data-items style="margin-top:24px">@foreach ($items as $c)@include('shop.parts.card')@endforeach</div>
        @if ($items->hasPages())<nav class="sf-pages" aria-label="หน้า">@if (! $items->onFirstPage())<a href="{{ $items->previousPageUrl() }}" rel="prev" aria-label="หน้าก่อน"><i class="bi bi-chevron-left" aria-hidden="true"></i></a>@endif @foreach ($items->getUrlRange(max(1, $items->currentPage() - 2), min($items->lastPage(), $items->currentPage() + 2)) as $p => $u)@if ($p === $items->currentPage())<span aria-current="page">{{ $p }}</span>@else<a href="{{ $u }}">{{ $p }}</a>@endif @endforeach @if ($items->hasMorePages())<a href="{{ $items->nextPageUrl() }}" rel="next" aria-label="หน้าถัดไป"><i class="bi bi-chevron-right" aria-hidden="true"></i></a>@endif</nav>@endif
    @endif
    <section class="sf-call"><div><h2>ไม่แน่ใจว่าอันไหนเหมาะ</h2><p>บอกปัญหาที่เจออยู่ ทีมงานช่วยเลือกให้</p></div><div class="act"><a class="sf-btn" href="{{ route('shop.contact') }}"><i class="bi bi-chat-dots" aria-hidden="true"></i>ให้ช่วยเลือก</a>@if ($me['tel'])<a class="sf-btn is-out" href="tel:{{ $me['tel'] }}"><i class="bi bi-telephone-fill" aria-hidden="true"></i>{{ $me['phone'] }}</a>@endif</div></section>
</div>
@endsection
