@extends('shop.layout')
@section('title', 'นโยบายความเป็นส่วนตัว')
@php $me = \App\Support\Storefront::contact(); $way = setting('privacy.contact') ?: implode(' หรือ ', array_filter([$me['phone'] ? 'โทร '.$me['phone'] : null, $me['email'] ? 'อีเมล '.$me['email'] : null])); @endphp
@section('content')
<div class="sf-wrap" style="max-width:760px;padding-bottom:60px"><h1 class="sf-h1" style="margin-bottom:18px;padding-top:34px !important">นโยบายความเป็นส่วนตัว</h1>
@if (setting('web.privacy'))<div class="sf-sec"><p>{{ setting('web.privacy') }}</p></div>
@else
    <section class="sf-sec"><h2>ข้อมูลที่เราเก็บ</h2><p>ชื่อบริษัท ชื่อผู้ติดต่อ เบอร์โทร อีเมล ข้อความที่คุณส่งผ่านฟอร์ม และเวลาที่กดยินยอม</p></section>
    <section class="sf-sec"><h2>ใช้ทำอะไร</h2><p>ติดต่อกลับและเสนอสินค้าหรือบริการตามเรื่องที่คุณส่งมา จะส่งข่าวทางอีเมลเฉพาะเมื่อคุณติ๊กรับไว้</p></section>
    <section class="sf-sec"><h2>สิทธิของคุณ</h2><p>ขอดู แก้ไข ลบ คัดค้าน หรือถอนความยินยอมได้ทุกเมื่อ{{ $way ? ' ติดต่อ '.$way : ' ผ่านหน้าติดต่อเรา' }} เมื่อขอไม่ให้ติดต่อ เราหยุดทันที</p></section>
    <section class="sf-sec"><h2>คุกกี้</h2><p>เว็บนี้ใช้คุกกี้เท่าที่จำเป็นให้ฟอร์มและการเข้าสู่ระบบทำงาน และนับจำนวนครั้งที่เปิดดูสินค้าโดยไม่เก็บว่าเป็นใคร</p></section>
@endif</div>
@endsection
