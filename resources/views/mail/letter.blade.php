<!DOCTYPE html>
<html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $title }}</title></head>
<body style="margin:0;background:#f4f5f7;font-family:Sarabun,'Noto Sans Thai',Tahoma,sans-serif;color:#1f2937">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:28px 14px">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:540px;background:#ffffff;border-radius:16px"><tr><td style="padding:28px 26px;font-size:16px;line-height:1.7">
<p style="margin:0 0 14px;color:#5b6472;font-size:14px">{{ setting('org.name', config('dealone.name')) }}</p>
<h1 style="margin:0 0 12px;font-size:21px;line-height:1.45">{{ $title }}</h1>
@foreach ($lines as $l)<p style="margin:0 0 12px">{{ $l }}</p>@endforeach
@if ($link)<p style="margin:22px 0"><a href="{{ $link }}" style="display:inline-block;background:{{ app(\App\Services\Theme::class)->primaryHex() }};color:#ffffff;text-decoration:none;font-weight:600;padding:12px 24px;border-radius:12px">{{ $button }}</a></p>
<p style="margin:0 0 12px;font-size:14px;color:#5b6472">ปุ่มกดไม่ได้ คัดลอกลิงก์นี้ไปเปิดในเบราว์เซอร์<br><span style="word-break:break-all">{{ $link }}</span></p>@endif
@if ($foot)<p style="margin:18px 0 0;padding-top:14px;border-top:1px solid #e5e7eb;font-size:14px;color:#5b6472">{{ $foot }}</p>@endif
</td></tr></table></td></tr></table>
</body></html>
