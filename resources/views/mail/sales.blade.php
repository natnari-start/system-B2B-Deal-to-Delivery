<!DOCTYPE html>
<html lang="th"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $email->subject }}</title></head>
<body style="margin:0;font-family:Sarabun,'Noto Sans Thai',Tahoma,sans-serif;color:#1f2937;font-size:16px;line-height:1.7">
<div style="max-width:640px;padding:16px">
@foreach (preg_split('/\R{2,}/u', trim($email->body)) as $p)<p style="margin:0 0 14px">{!! nl2br(e($p)) !!}</p>@endforeach
@php $links = $email->items->where('kind', 'ready')->whereNotNull('url'); @endphp
@if ($links->isNotEmpty())<p style="margin:18px 0 6px"><b>เอกสาร</b></p><ul style="margin:0 0 14px;padding-left:22px">@foreach ($links as $i)<li><a href="{{ $i->url }}">{{ $i->label }}</a></li>@endforeach</ul>@endif
<div style="margin-top:26px;padding-top:12px;border-top:1px solid #e5e7eb;font-size:13px;color:#5b6472">{!! nl2br(e($foot)) !!}<br><a href="{{ \App\Services\Email\SalesMail::stopLink($email) }}" style="color:#5b6472">ไม่ต้องการให้ติดต่ออีก กดที่นี่</a></div>
</div></body></html>
