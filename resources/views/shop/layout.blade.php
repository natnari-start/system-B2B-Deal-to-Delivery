@php
    $S = \App\Support\Storefront::class; $me = $S::contact(); $org = $me['name']; $logo = setting('org.logo') ? public_file(setting('org.logo')) : null; $T = app(\App\Services\Theme::class);
    $tone = $T->tokens($T->resolve('custom', setting('web.color') ?: $T->primaryHex())); $nav = [['shop.index', 'สินค้าและบริการ'], ['shop.contact', 'ติดต่อเรา']];
    $about = setting('web.intro') ?: 'สินค้าและบริการจาก '.$org.' ดูรายละเอียดและขอข้อมูลได้ทันที';
@endphp
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"><meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') | {{ $org }}</title>
    <meta name="description" content="@yield('desc', $about)">
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <meta property="og:site_name" content="{{ $org }}"><meta property="og:type" content="website"><meta property="og:title" content="@yield('title')"><meta property="og:url" content="@yield('canonical', url()->current())"><meta property="og:description" content="@yield('desc', $about)"><meta property="og:locale" content="th_TH">
    @hasSection('image')<meta property="og:image" content="@yield('image')"><meta name="twitter:card" content="summary_large_image">@endif
    @if (! $S::on())<meta name="robots" content="noindex">@else @yield('robots')@endif
    <meta name="theme-color" content="{{ $tone['--sb-primary'] }}">
    <link rel="icon" href="{{ $logo ?? asset('img/icon.svg') }}">
    <link rel="stylesheet" href="{{ asset('fonts/sarabun/sarabun.css') }}"><link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/storefront.css') }}?v={{ @filemtime(public_path('css/storefront.css')) }}">
    <style>:root{--sf-accent:{{ $tone['--sb-primary'] }};--sf-accent-dark:{{ $tone['--sb-primary-700'] }};--sf-soft:{{ $tone['--sb-primary-50'] }}}</style>
</head>
<body class="sf @yield('body')">
@if (! $S::on())<div class="sf-preview">ตัวอย่างหน้าเว็บ ลูกค้ายังไม่เห็นจนกว่าจะเปิดใช้ @can(\App\Support\Permissions::SETTINGS)<a href="{{ route('settings.web') }}">ไปหน้าตั้งค่า</a>@endcan</div>@endif
<header class="sf-head"><div class="sf-wrap sf-top">
    <a class="sf-logo" href="{{ route('shop.index') }}">@if ($logo)<img src="{{ $logo }}" alt="{{ $org }}">@else<i class="bi bi-briefcase-fill" aria-hidden="true"></i>@endif<span>{{ $org }}</span></a>
    <nav class="sf-nav" aria-label="เมนูหลัก"><button type="button" class="sf-round x" data-nav aria-label="ปิดเมนู"><i class="bi bi-x-lg" aria-hidden="true"></i></button>@foreach ($nav as [$r, $l])<a href="{{ route($r) }}" @if (request()->routeIs($r)) aria-current="page" @endif>{{ $l }}</a>@endforeach
        @auth <a class="sf-login" href="{{ route('home') }}"><i class="bi bi-speedometer2" aria-hidden="true"></i>หลังบ้าน</a> @else <a class="sf-login" href="{{ route('login') }}" rel="nofollow"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>เข้าสู่ระบบ</a> @endauth</nav>
    <button type="button" class="sf-round sf-burger" style="margin-left:auto" data-nav aria-expanded="false" aria-label="เปิดเมนู"><i class="bi bi-list" aria-hidden="true"></i></button>
</div></header>
<main>@yield('content')</main>
<footer class="sf-foot"><div class="sf-wrap">
    <div class="cols">
        <div><h2>{{ $org }}</h2>@if ($me['address'])<p>{{ $me['address'] }}</p>@endif @if ($me['tel'])<p><a href="tel:{{ $me['tel'] }}"><i class="bi bi-telephone" aria-hidden="true"></i> {{ $me['phone'] }}</a></p>@endif @if ($me['email'])<p><a href="mailto:{{ $me['email'] }}"><i class="bi bi-envelope" aria-hidden="true"></i> {{ $me['email'] }}</a></p>@endif @if ($me['hours'])<p><i class="bi bi-clock" aria-hidden="true"></i> {{ $me['hours'] }}</p>@endif
            <ul class="sf-social">@foreach ([['line', $me['line'], 'LINE'], ['facebook', $S::url(setting('web.facebook')), 'Facebook']] as [$i, $u, $l])@if ($u)<li><a href="{{ $u }}" target="_blank" rel="noopener" aria-label="{{ $l }}"><i class="bi bi-{{ $i }}" aria-hidden="true"></i></a></li>@endif @endforeach</ul></div>
        <div><h2>เมนู</h2><ul>@foreach ($nav as [$r, $l])<li><a href="{{ route($r) }}">{{ $l }}</a></li>@endforeach</ul></div>
        <div>@if (setting('web.about'))<h2>เกี่ยวกับเรา</h2><p style="white-space:pre-line">{{ setting('web.about') }}</p>@endif</div>
    </div>
    <div class="end"><span>&copy; {{ now()->year + 543 }} {{ $org }}</span><span><a href="{{ route('shop.privacy') }}">ความเป็นส่วนตัว</a></span></div>
</div></footer>
<script src="{{ asset('js/storefront.js') }}?v={{ @filemtime(public_path('js/storefront.js')) }}"></script>
</body>
</html>
