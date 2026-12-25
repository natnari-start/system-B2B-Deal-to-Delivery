{{-- ไม่พึ่ง layout หรือฐานข้อมูล หน้าแจ้งปัญหาจึงขึ้นได้แม้ระบบล่ม --}}
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $title }}</title>
    <link rel="stylesheet" href="{{ asset('fonts/sarabun/sarabun.css') }}"><link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/font/bootstrap-icons.min.css') }}">
    <style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f4f5f7;color:#1f2937;font:400 16px/1.6 Sarabun,sans-serif;text-align:center}main{padding:32px 24px;max-width:420px}.i{width:72px;height:72px;border-radius:20px;background:#e9f1fd;color:#1F6FEB;display:grid;place-items:center;font-size:2rem;margin:0 auto 18px}h1{font-size:1.5rem;margin:0 0 6px}p{color:#5b6472;margin:0 0 22px}a{display:inline-block;background:#1F6FEB;color:#fff;text-decoration:none;font-weight:600;padding:12px 24px;border-radius:12px}small{display:block;margin-top:18px;color:#6b7280}</style>
</head>
<body><main><div class="i"><i class="bi bi-{{ $icon }}"></i></div><h1>{{ $title }}</h1><p>{{ $text }}</p><a href="{{ url('/') }}">กลับหน้าหลัก</a><small>รหัส {{ $code }}</small></main></body>
</html>
