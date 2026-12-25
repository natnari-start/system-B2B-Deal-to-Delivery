@extends('layouts.base')

@section('superapp', '1')
@section('ux', '1')
@section('body-class', 'sb-app')

@section('body')
@php
    $me = auth()->user();
    $navItems = \App\Support\Menu::items($me);
    $railItems = array_values(array_filter($navItems, fn ($i) => empty($i['bottom'])));
    $settingsItem = collect($navItems)->firstWhere('key', 'settings');
    $bottomItems = \App\Support\Menu::bottom($me);
    $ctx = app(\App\Services\WorkspaceContext::class);
    $mySpaces = $ctx->allowed($me);
    $nowSpace = $ctx->current();
    $hub = \App\Support\SettingsHub::current($me);
    $orgName = setting('org.name', config('dealone.name'));
    $initial = \App\Support\Ui\Ui::initial($me->name);
    $logo = setting('org.logo');
    $logoUrl = $logo ? public_file($logo) : null;
    $home = route('home');
    $hasPageHead = View::hasSection('page-title') && ! View::hasSection('no-page-head');
@endphp

{{-- ===================== Rail ซ้าย (จอคอม) ===================== --}}
<aside class="sb-rail" aria-label="เมนูหลัก">
    <a href="{{ route('home') }}" class="sb-rail-logo" title="{{ $orgName }}">
        @if ($logoUrl)
            <img src="{{ $logoUrl }}" alt="โลโก้ {{ $orgName }}">
        @else
            <i class="bi bi-briefcase-fill"></i>
        @endif
    </a>

    <nav class="sb-rail-nav">
        @foreach ($railItems as $item)
            @if (isset($item['children']) && count($item['children']) > 1)
                <button type="button" class="sb-rail-item {{ $item['active'] ? 'is-active' : '' }}"
                        data-sb-fly="{{ $item['key'] }}" aria-haspopup="true" aria-expanded="false" title="{{ $item['label'] }}">
                    <i class="bi bi-{{ $item['icon'] }}"></i>
                    <span>{{ $item['label'] }}</span>
                    @if (! empty($item['badge']))<b class="sb-badge">{{ $item['badge'] > 99 ? '99+' : $item['badge'] }}</b>@endif
                </button>
            @else
                @php $link = isset($item['children']) ? $item['children'][0] + ['icon' => $item['icon']] : $item; @endphp
                <a href="{{ $link['url'] }}" class="sb-rail-item {{ ($item['active'] ?? false) ? 'is-active' : '' }}" title="{{ $item['label'] }}"
                   @if (! empty($item['external'])) target="_blank" rel="noopener" @endif>
                    <i class="bi bi-{{ $item['icon'] }}"></i>
                    <span>{{ $item['label'] }}</span>
                    @if (! empty($item['badge']))<b class="sb-badge">{{ $item['badge'] > 99 ? '99+' : $item['badge'] }}</b>@endif
                </a>
            @endif
        @endforeach
    </nav>

    <div class="sb-rail-bottom">
        @if ($settingsItem)
            <a href="{{ $settingsItem['url'] }}" class="sb-rail-item {{ $settingsItem['active'] ? 'is-active' : '' }}" title="ตั้งค่า">
                <i class="bi bi-gear"></i>
                <span>ตั้งค่า</span>
                @if ($settingsItem['badge'])<b class="sb-badge">{{ $settingsItem['badge'] }}</b>@endif
            </a>
        @endif
        <div class="dropdown dropend">
            <button type="button" class="sb-rail-avatar" data-bs-toggle="dropdown" aria-label="บัญชีของฉัน" title="บัญชีของฉัน">{{ $initial }}</button>
            @include('partials.profile-menu')
        </div>
    </div>
</aside>

{{-- แผงเมนูย่อยข้าง rail: กดไอคอนหมวดแล้วเลื่อนออกมา --}}
@foreach ($railItems as $item)
    @continue(! isset($item['children']) || count($item['children']) < 2)
    <div class="sb-fly" id="sbFly-{{ $item['key'] }}" hidden>
        <div class="sb-fly-head">
            <span class="sb-fly-ico tile-{{ $item['tile'] ?? 'primary' }}"><i class="bi bi-{{ $item['icon'] }}"></i></span>
            <strong>{{ $item['label'] }}</strong>
        </div>
        @foreach ($item['children'] as $child)
            <a href="{{ $child['url'] }}" class="sb-fly-link {{ $child['active'] ? 'is-active' : '' }}">
                <i class="bi bi-{{ $child['icon'] ?? 'dot' }}"></i>
                <span>{{ $child['label'] }}</span>
                @if (! empty($child['badge']))<span class="badge rounded-pill text-bg-danger ms-auto">{{ $child['badge'] }}</span>@endif
            </a>
        @endforeach
    </div>
@endforeach

{{-- ===================== ส่วนเนื้อหา ===================== --}}
<div class="sb-main">
    <header class="sb-topbar">
        <a href="{{ $home }}" class="sb-topbar-logo d-lg-none" aria-label="หน้าหลัก">
            @if ($logoUrl)<img src="{{ $logoUrl }}" alt="">@else<i class="bi bi-briefcase-fill"></i>@endif
        </a>

        <div class="sb-topbar-title">
            <strong title="{{ $orgName }}">{{ $orgName }}</strong>
            <span>{{ $nowSpace?->name ?? $me->roleLabel() }}</span>
        </div>

        <button type="button" class="sb-search-pill" data-sb-search aria-label="ค้นหา หรือสั่งงาน">
            <i class="bi bi-search"></i>
            <span>ค้นหา หรือสั่งงาน</span>
            <kbd>Ctrl K</kbd>
        </button>

        <div class="sb-topbar-actions">
            @if ($mySpaces->count() > 1)
                <div class="dropdown">
                    <button type="button" class="sb-icon-btn" data-bs-toggle="dropdown" aria-label="สลับพื้นที่ทำงาน" title="สลับพื้นที่ทำงาน"><i class="bi bi-layers"></i></button>
                    <form method="POST" action="{{ route('workspace.switch') }}" class="dropdown-menu dropdown-menu-end sb-profile-menu">
                        @csrf
                        @foreach ($mySpaces as $w)
                            <button type="submit" name="workspace_id" value="{{ $w->id }}" @class(['dropdown-item text-truncate', 'active' => $nowSpace?->id === $w->id])><i class="bi bi-{{ $nowSpace?->id === $w->id ? 'check2' : 'layers' }} me-2"></i>{{ $w->name }}</button>
                        @endforeach
                    </form>
                </div>
            @endif
            <button type="button" class="sb-icon-btn d-lg-none" data-sb-search aria-label="ค้นหา" title="ค้นหา"><i class="bi bi-search"></i></button>
            @unless ($me->must_change_password)
                @php $bellN = \App\Models\Notice::mine()->whereNull('read_at')->count(); $bell = \App\Models\Notice::mine()->latest('id')->limit(6)->get(); @endphp
                <div class="dropdown">
                    <button type="button" class="sb-icon-btn" data-bs-toggle="dropdown" aria-label="แจ้งเตือน{{ $bellN ? ' ยังไม่อ่าน '.$bellN.' เรื่อง' : '' }}" title="แจ้งเตือน"><i class="bi bi-bell"></i>@if ($bellN)<b class="sb-badge">{{ $bellN > 99 ? '99+' : $bellN }}</b>@endif</button>
                    <div class="dropdown-menu dropdown-menu-end dl-bell">
                        <div class="hd"><b>แจ้งเตือน</b>@if ($bellN)<button type="button" class="btn btn-sm btn-light" data-ux-post="{{ route('notices.read') }}">อ่านทั้งหมด</button>@endif</div>
                        <div class="bd">@forelse ($bell as $n)@include('notices.row')@empty<p>ยังไม่มีแจ้งเตือน</p>@endforelse</div>
                        <a class="ft" href="{{ route('notices.index') }}">ดูทั้งหมด</a>
                    </div>
                </div>
            @endunless
            @if (! $me->must_change_password && \App\Support\Storefront::linked($me))<a class="sb-icon-btn" href="{{ route('shop.index') }}" target="_blank" rel="noopener" aria-label="ดูหน้าเว็บแคตตาล็อก" title="ดูหน้าเว็บแคตตาล็อก"><i class="bi bi-globe2" aria-hidden="true"></i></a>@endif
            @unless ($me->must_change_password)<a class="sb-icon-btn dl-help" href="{{ \App\Support\Guide::here() }}" aria-label="วิธีใช้หน้านี้" title="วิธีใช้หน้านี้"><i class="bi bi-question-circle"></i></a>@endunless
            <button type="button" class="sb-icon-btn" data-ux="prefs" aria-label="การแสดงผล" title="การแสดงผล"><i class="bi bi-sliders2"></i></button>

            <div class="dropdown">
                <button type="button" class="sb-profile" data-bs-toggle="dropdown" aria-label="บัญชีของฉัน">
                    <span class="sb-avatar">{{ $initial }}</span>
                    <span class="sb-profile-text d-none d-xl-block">
                        <strong>{{ $me->name }}</strong>
                        <small>{{ $me->roleLabel() }}</small>
                    </span>
                    <i class="bi bi-chevron-down d-none d-xl-inline small text-muted"></i>
                </button>
                @include('partials.profile-menu', ['align' => 'end'])
            </div>
        </div>
    </header>

    <main class="sb-content">
        @if ($hub)
            {{-- หน้าตั้งค่า: หัวหมวด + หัวข้อในหมวด (เมนู "ตั้งค่า" เมนูเดียว) --}}
            <div class="settings-crumb">
                <a href="{{ route('settings.index') }}"><i class="bi bi-gear"></i> ตั้งค่า</a>
                <i class="bi bi-chevron-right"></i>
                <span>{{ $hub['group']['label'] }}</span>
            </div>
            <nav class="settings-subnav mb-3">
                @foreach ($hub['group']['items'] as $item)
                    <a href="{{ $item['url'] }}" class="{{ $item['current'] ? 'is-active' : '' }}">
                        <i class="bi bi-{{ $item['icon'] }}"></i>{{ $item['label'] }}
                        @if ($item['badge'])<span class="badge rounded-pill text-bg-danger">{{ $item['badge'] }}</span>@endif
                    </a>
                @endforeach
            </nav>
        @elseif ($trail = \App\Support\Menu::trail($me))
            {{-- แถบนำทางสร้างจากเมนูเอง ไม่ต้องเขียนในแต่ละหน้า --}}
            @php
                $crumbPage = trim(strip_tags((string) View::getSection('page-title')));
                $crumbs = [['label' => $trail['group'], 'url' => $trail['label'] ? null : $trail['group_url']]];
                if ($trail['label'] && $trail['label'] !== $trail['group']) {
                    $crumbs[] = ['label' => $trail['label'], 'url' => $trail['url']];
                }
                $isListPage = rtrim((string) end($crumbs)['url'], '/') === rtrim(url()->current(), '/');
                if ($crumbPage !== '' && ! $isListPage && ! in_array($crumbPage, array_column($crumbs, 'label'), true)) {
                    $crumbs[] = ['label' => $crumbPage, 'url' => null];
                }
            @endphp
            <nav class="settings-crumb" aria-label="ตำแหน่งของหน้านี้">
                <a href="{{ $home }}"><i class="bi bi-house-door"></i> หน้าหลัก</a>
                @foreach ($crumbs as $c)
                    <i class="bi bi-chevron-right"></i>
                    @if ($c['url'] && ! $loop->last)
                        <a href="{{ $c['url'] }}">{{ $c['label'] }}</a>
                    @elseif ($loop->last)
                        <span aria-current="page">{{ $c['label'] }}</span>
                    @else
                        <span class="text-muted">{{ $c['label'] }}</span>
                    @endif
                @endforeach
            </nav>
        @endif

        @if ($hasPageHead)
            <div class="page-head">
                <div class="min-w-0">
                    <h1>@yield('page-title')</h1>
                    @hasSection('page-sub')
                        <p class="sub">@yield('page-sub')</p>
                    @endif
                </div>
                @hasSection('page-actions')
                    <div class="actions">@yield('page-actions')</div>
                @endif
            </div>
        @endif

        {{-- error/validation ยังแสดงเป็น alert เพราะต้องอ่านนาน ส่วน success ไปเป็น toast --}}
        @include('partials.alerts')

        @yield('content')

    </main>
</div>

{{-- ===================== เมนูล่าง (มือถือ) ===================== --}}
@php $half = intdiv(count($bottomItems), 2); @endphp
<nav class="sb-bottom-nav" aria-label="เมนูลัด" style="--nav-n:{{ $half * 2 + 1 }}">
    @foreach (array_slice($bottomItems, 0, $half) as $item)
        <a href="{{ $item['url'] }}" class="{{ $item['active'] ? 'is-active' : '' }}">
            <i class="bi bi-{{ $item['icon'] }}"></i><span>{{ $item['label'] }}</span>
        </a>
    @endforeach
    <button type="button" class="sb-bottom-center" data-bs-toggle="offcanvas" data-bs-target="#sbMenuSheet" aria-label="เมนูทั้งหมด">
        <span><i class="bi bi-grid-3x3-gap-fill"></i></span>เมนู
    </button>
    @foreach (array_slice($bottomItems, $half, $half) as $item)
        <a href="{{ $item['url'] }}" class="{{ $item['active'] ? 'is-active' : '' }}">
            <i class="bi bi-{{ $item['icon'] }}"></i><span>{{ $item['label'] }}</span>
        </a>
    @endforeach
</nav>

{{-- เมนูทั้งหมดแบบกริดไอคอน (ปุ่มกลางของเมนูล่าง) --}}
<div class="offcanvas offcanvas-bottom sb-sheet" tabindex="-1" id="sbMenuSheet" aria-label="เมนูทั้งหมด">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title">เมนูทั้งหมด</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="ปิด"></button>
    </div>
    <div class="offcanvas-body pt-0">
        @include('partials.menu-grid', ['items' => $navItems])
    </div>
</div>

{{-- ค้นหาและสั่งงาน (Ctrl K) เมนู + คำสั่งด่วน + หน้าที่เพิ่งเปิด วาดโดย public/js/ui-v5.js --}}
<script type="application/json" id="sbMenuData">{!! json_encode(\App\Support\Menu::client($me), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endsection

@push('scripts')
    <script>
        // จอมือถือ: เลื่อนแถบหัวข้อให้เห็นหัวข้อที่เปิดอยู่
        (function (a) { if (a) a.parentNode.scrollLeft = a.offsetLeft - (a.parentNode.clientWidth - a.offsetWidth) / 2; })(document.querySelector('.settings-subnav .is-active'));
    </script>
    <script src="{{ asset('js/superapp.js') }}?v={{ @filemtime(public_path('js/superapp.js')) }}"></script>
    <script src="{{ asset('js/notify.js') }}?v={{ @filemtime(public_path('js/notify.js')) }}"></script>
@endpush
