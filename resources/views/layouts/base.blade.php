{{-- DealOne - Developed by Naiyachon Ponthong --}}
<!DOCTYPE html>
<html lang="th" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'หน้าหลัก') | {{ setting('org.name', config('dealone.name')) }}</title>

    <meta name="author" content="Naiyachon Ponthong">
    <meta name="robots" content="noindex">
    <link rel="icon" href="{{ setting('org.logo') ? public_file(setting('org.logo')) : asset('img/icon.svg') }}">

    {{-- meta สำหรับ SEO / Open Graph หน้า frontend เป็นผู้ push เข้ามา --}}
    @stack('meta')

    {{-- asset ทั้งหมดเก็บในเครื่อง ไม่พึ่ง CDN --}}
    <link rel="stylesheet" href="{{ asset('fonts/sarabun/sarabun.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
    @hasSection('superapp')
        {{-- Super App UI: สี/control (sb-base) + โครงหน้าจอ (app) แล้วธีมสีจากหน้าตั้งค่าต้องอยู่ท้ายสุด --}}
        <link rel="stylesheet" href="{{ asset('css/sb-base.css') }}?v={{ @filemtime(public_path('css/sb-base.css')) }}">
        <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) }}">
        {!! app(\App\Services\Theme::class)->styleTag() !!}
        <meta name="theme-color" content="{{ app(\App\Services\Theme::class)->primaryHex() }}">
    @endif
    @hasSection('ux')
        {{-- หน้าด้านใน v4 (ui-*) + ชุดใช้ง่าย v5 (ux-*) เปิดด้วย @section('ux', '1') ใน layout ที่ต้องการ --}}
        <link rel="stylesheet" href="{{ asset('css/ui-inner.css') }}?v={{ @filemtime(public_path('css/ui-inner.css')) }}">
        <link rel="stylesheet" href="{{ asset('css/ui-v5.css') }}?v={{ @filemtime(public_path('css/ui-v5.css')) }}">
        <script>
            /* โหมดมืด ขนาดตัวอักษร ความแน่น ที่ผู้ใช้เลือกไว้ ต้องใส่ก่อนวาดหน้า จอจะได้ไม่วาบ */
            (function (r) { try {
                var p = JSON.parse(localStorage.getItem('ux:{{ \App\Support\Ui\Ui::key() }}:prefs') || '{}');
                if (p.theme === 'dark' || (p.theme === 'auto' && matchMedia('(prefers-color-scheme: dark)').matches)) r.setAttribute('data-bs-theme', 'dark');
                if (p.size) r.setAttribute('data-ux-size', p.easy && p.size === 'md' ? 'lg' : p.size);
                if (p.density) r.setAttribute('data-ux-density', p.density);
                if (p.easy) r.setAttribute('data-ux-easy', '1');
            } catch (e) { /* ใช้ค่าเริ่มต้น */ } })(document.documentElement);
        </script>
    @endif
    <link rel="stylesheet" href="{{ asset('css/dealone.css') }}?v={{ @filemtime(public_path('css/dealone.css')) }}">
    @stack('styles')
</head>
<body class="@yield('body-class')">

@yield('body')

{{-- Flash message → toast --}}
<div id="flash-data" class="d-none"
     data-success="{{ session('success') }}"
     data-error="{{ session('error') }}"
     data-warning="{{ session('warning') }}"
     data-info="{{ session('info') }}"
     @if (session('undo')) data-undo="{{ json_encode(session('undo'), JSON_UNESCAPED_SLASHES) }}" @endif></div>

<script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
@hasSection('ux')
    <script src="{{ asset('js/ui-v5.js') }}?v={{ @filemtime(public_path('js/ui-v5.js')) }}"></script>
    <script src="{{ asset('js/ui-laravel.js') }}?v={{ @filemtime(public_path('js/ui-laravel.js')) }}"></script>
@endif
<script src="{{ asset('js/app.js') }}?v={{ file_exists(public_path('js/app.js')) ? filemtime(public_path('js/app.js')) : time() }}"></script>
@stack('scripts')
</body>
</html>
