@extends('shop.layout')
@php
    $me = \App\Support\Storefront::contact(); $n = count($c['photos']); $desc = $c['teaser'] ?: $c['name'].' จาก '.$me['name'];
    $ld = array_filter(['@context' => 'https://schema.org', '@type' => 'Service', 'name' => $c['name'], 'url' => $c['url'], 'description' => $desc, 'category' => $c['cat'], 'image' => array_column($c['photos'], 'full'), 'provider' => array_filter(['@type' => 'Organization', 'name' => $me['name'], 'telephone' => $me['phone']])]);
@endphp
@section('title', $c['name'])
@section('desc', $desc)
@section('canonical', $c['url'])
@if ($c['photo'])@section('image', $c['photo'])@endif
@section('body', 'has-dock')
@section('content')
<script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@if ($n)<div class="sf-gal {{ $n < 3 ? 'is-few' : '' }}" data-rail="ul"><ul>@foreach ($c['photos'] as $p)<li><button type="button" data-full="{{ $p['full'] }}" aria-label="ดูรูปที่ {{ $loop->iteration }} เต็มจอ"><img src="{{ $loop->index < 3 ? $p['full'] : $p['thumb'] }}" alt="{{ $c['name'] }} รูปที่ {{ $loop->iteration }}" @if ($loop->index > 2) loading="lazy" @endif></button></li>@endforeach</ul>@if ($n > 1)<span class="n" aria-hidden="true">1 / {{ $n }}</span>@endif</div>
@else<div class="sf-cover">@include('shop.parts.ph')</div>@endif
<div class="sf-wrap"><div class="sf-page">
    <div>
        <div class="sf-badges">@if ($c['pin'])<span class="sf-badge is-red">แนะนำ</span>@endif @if ($c['cat'])<a class="sf-badge is-ok" href="{{ $c['cat_url'] }}">{{ $c['cat'] }}</a>@endif</div>
        <div class="sf-title"><div><h1>{{ $c['name'] }}</h1>@if ($c['by'])<p class="sf-meta"><span>โดย {{ $c['by'] }}</span></p>@endif</div><button type="button" class="sf-round" data-share="{{ $c['url'] }}" aria-label="แชร์หน้านี้"><i class="bi bi-share" aria-hidden="true"></i></button></div>
        <div style="height:22px"></div>
        @if ($c['points'])<section class="sf-sec"><h2>จุดเด่น</h2><ul class="sf-ticks">@foreach ($c['points'] as $x)<li>{{ $x }}</li>@endforeach</ul></section>@endif
        @if ($c['detail'])<section class="sf-sec"><h2>ทำอะไรได้</h2><p>{{ $c['detail'] }}</p></section>@endif
        @if ($c['fit'])<section class="sf-sec"><h2>เหมาะกับใคร</h2><p>{{ $c['fit'] }}</p></section>@endif
        <section class="sf-sec"><h2>เริ่มอย่างไร</h2><ol class="sf-steps">@foreach (['ฝากชื่อและเบอร์' => 'กดขอข้อมูล บอกจำนวนสาขาหรือปัญหาที่เจอไว้ด้วยได้', 'ทีมงานโทรกลับ' => 'ถามเพิ่มให้เข้าใจงานจริง แล้วส่งรายละเอียดและราคา', 'ตัดสินใจเมื่อพร้อม' => 'ไม่สะดวกให้ติดต่อเมื่อไร บอกได้ เราหยุดทันที'] as $t => $x)<li><b>{{ $t }}</b>{{ $x }}</li>@endforeach</ol></section>
    </div>
    <aside class="sf-side"><div class="sf-box">@if ($c['price'])<div class="sf-price is-big">{{ $c['price'] }}</div>@else<div class="sf-price is-big">สอบถามราคา</div><p class="sf-note" style="margin:0 !important">ราคาขึ้นกับขนาดงาน ทีมงานเสนอให้ตามจริง</p>@endif<hr>
        <div class="sf-stack"><button type="button" class="sf-btn is-go" data-dlg="#sfAsk"><i class="bi bi-chat-dots" aria-hidden="true"></i>ขอข้อมูลและราคา</button>@if ($me['line'])<a class="sf-btn is-soft" href="{{ $me['line'] }}" target="_blank" rel="noopener"><i class="bi bi-line" aria-hidden="true"></i>ทัก LINE</a>@endif</div>
        @if ($me['tel'])<div class="sf-who"><div><b>โทรหาเรา</b><div class="sf-num">{{ $me['phone'] }}</div></div><a class="sf-round" href="tel:{{ $me['tel'] }}" aria-label="โทร {{ $me['phone'] }}"><i class="bi bi-telephone-fill" aria-hidden="true"></i></a></div>@endif
        @if ($me['hours'])<p class="sf-note"><i class="bi bi-clock" aria-hidden="true"></i> {{ $me['hours'] }}</p>@endif</div></aside>
</div></div>
@if ($more)<section class="sf-more"><div class="sf-wrap"><h2>รายการอื่น</h2><div class="rail" data-rail=".sf-items"><div class="sf-items is-grid">@foreach ($more as $m)@include('shop.parts.card', ['c' => $m])@endforeach</div></div></div></section>@endif
<div class="sf-dock">@if ($me['tel'])<a class="sf-btn is-soft" href="tel:{{ $me['tel'] }}" aria-label="โทร"><i class="bi bi-telephone-fill" aria-hidden="true"></i></a>@endif @if ($me['line'])<a class="sf-btn is-soft" href="{{ $me['line'] }}" target="_blank" rel="noopener" aria-label="ทัก LINE"><i class="bi bi-line" aria-hidden="true"></i></a>@endif<button type="button" class="sf-btn is-go" style="grid-column-end:-1" data-dlg="#sfAsk">ขอข้อมูลและราคา</button></div>
<dialog class="sf-dlg" id="sfAsk" aria-label="ขอข้อมูล {{ $c['name'] }}">@include('shop.parts.form', ['title' => 'ขอข้อมูล '.$c['name'], 'dlg' => true])</dialog>
@endsection
