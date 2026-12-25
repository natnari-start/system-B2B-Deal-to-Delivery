@php
    $theme = app(\App\Services\Theme::class);
    $labels = [1 => ['ตรวจเครื่อง', 'PHP และสิทธิ์ไฟล์'], 2 => ['ฐานข้อมูล', 'เชื่อมต่อฐานข้อมูล'], 3 => ['องค์กรและบัญชี', 'ชื่อองค์กร บัญชีเจ้าของ'], 4 => ['ติดตั้ง', 'สร้างตารางและเปิดระบบ']];
    $step = $step ?? 1;
@endphp
<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="author" content="Naiyachon Ponthong">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#243954">
    <title>{{ $title ?? 'ติดตั้ง DealOne' }}</title>
    <link rel="icon" href="{{ asset('img/icon.svg') }}">
    <link href="{{ asset('fonts/sarabun/sarabun.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}" rel="stylesheet">
    @foreach (['sb-base', 'app', 'installer'] as $f)
    <link href="{{ asset("css/$f.css") }}?v={{ @filemtime(public_path("css/$f.css")) }}" rel="stylesheet">
    @endforeach
    <style id="theme-vars">{!! $theme->css($theme->resolve($theme::DEFAULT)) !!}</style>
</head>
<body>
<div class="inst-wrap">
    <aside class="inst-side {{ $step ? '' : 'no-steps' }}">
        <div class="inst-brand"><span class="sb-logo"><i class="bi bi-briefcase-fill"></i></span><div><b>DealOne</b><small>{{ $brandSub ?? ($step ? 'ติดตั้งระบบขาย B2B' : 'อัปเดตระบบ') }}</small></div></div>
        <img src="{{ asset('img/art-login.webp') }}" alt="" class="art" onerror="this.remove()">
        @if ($step)
            <ol class="inst-steps">
                @foreach ($labels as $n => [$t, $s])
                    <li class="{{ $n < $step ? 'done' : ($n === $step ? 'cur' : '') }}"><span class="n">@if ($n < $step)<i class="bi bi-check-lg"></i>@else{{ $n }}@endif</span><div>{{ $t }}<small>{{ $s }}</small></div></li>
                @endforeach
            </ol>
        @endif
        <div class="inst-credit">เวอร์ชัน {{ config('dealone.version') }}</div>
    </aside>
    <main class="inst-main">
        <div class="inst-box">
            <div class="inst-top">
                <div class="inst-brand"><span class="sb-logo"><i class="bi bi-briefcase-fill"></i></span><div><b>DealOne</b><small class="text-muted">{{ $brandSub ?? ($step ? 'ติดตั้งระบบขาย B2B' : 'อัปเดตระบบ') }}</small></div></div>
                @if ($step)<div class="bar">@for ($n = 1; $n <= 4; $n++)<i class="{{ $n <= min($step, 4) ? 'on' : '' }}"></i>@endfor</div>@endif
            </div>
            @yield('content')
        </div>
    </main>
</div>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script>
window.INST = {
  csrf: document.querySelector('meta[name=csrf-token]').content,
  async post(url, data) {
    const r = await fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': this.csrf, Accept: 'application/json', ...(data instanceof FormData ? {} : { 'Content-Type': 'application/json' }) }, body: data instanceof FormData ? data : JSON.stringify(data || {}) });
    let j = {}; try { j = await r.json(); } catch (e) { j = { ok: false, message: 'เซิร์ฟเวอร์ตอบกลับผิดรูปแบบ (HTTP ' + r.status + ')' }; }
    if (r.status === 422 && j.errors) j = { ok: false, message: Object.values(j.errors).flat().join(' ') };
    if (r.status === 419) j = { ok: false, message: j.message || 'หน้านี้เปิดค้างนานเกินไป กดรีเฟรชแล้วลองใหม่' };
    return j;
  },
  esc: (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c])),
};
document.querySelectorAll('[data-eye]').forEach((b) => b.addEventListener('click', () => { const i = document.getElementById(b.dataset.eye); i.type = i.type === 'password' ? 'text' : 'password'; b.querySelector('i').className = 'bi bi-' + (i.type === 'password' ? 'eye' : 'eye-slash'); }));
document.querySelectorAll('form[data-busy]').forEach((f) => f.addEventListener('submit', () => { const b = f.querySelector('[type=submit]'); if (b) { b.disabled = true; b.innerHTML = '<span class="spinner-border spinner-border-sm"></span> ' + f.dataset.busy; } }));
</script>
@stack('scripts')
</body>
</html>
