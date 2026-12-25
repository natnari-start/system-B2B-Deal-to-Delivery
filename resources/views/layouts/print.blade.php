{{-- DealOne - Developed by Naiyachon Ponthong --}}
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}"><meta name="robots" content="noindex, nofollow"><meta name="author" content="Naiyachon Ponthong">
    <title>@yield('title')</title>
    <link rel="icon" href="{{ setting('org.logo') ? public_file(setting('org.logo')) : asset('img/icon.svg') }}">
    <link rel="stylesheet" href="{{ asset('fonts/sarabun/sarabun.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/print.css') }}?v={{ @filemtime(public_path('css/print.css')) }}">
    <style>@page { size: @yield('paper', 'A4'); margin: @yield('margin', '14mm'); }</style>
</head>
<body class="@yield('body')">
<div class="bar">@yield('bar')</div>
@yield('content')
<script src="{{ asset('js/print.js') }}?v={{ @filemtime(public_path('js/print.js')) }}"></script>
</body>
</html>
