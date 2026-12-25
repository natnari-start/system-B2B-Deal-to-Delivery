@extends('layouts.admin')

@section('title', 'หน้าเว็บแคตตาล็อก')

@section('content')
@php $on = \App\Support\Storefront::on(); $url = route('shop.index'); @endphp
<x-ui.head title="หน้าเว็บแคตตาล็อก" icon="globe2" :sub="$on ? 'เปิดอยู่ มีสินค้าบนเว็บ '.$n.' รายการ' : 'ปิดอยู่ ลูกค้ายังไม่เห็น'"><a class="btn btn-light" href="{{ $url }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>{{ $on ? 'เปิดหน้าเว็บ' : 'ดูตัวอย่าง' }}</a></x-ui.head>
@if (! $n)<div class="ux-note t-warning"><i class="bi bi-box-seam" aria-hidden="true"></i><span class="grow"><b>ยังไม่มีสินค้าบนเว็บ</b> เปิดแคตตาล็อก แตะสินค้า แล้วกดหน้าเว็บ เพื่อใส่รูปและเปิดแสดงทีละรายการ</span><a class="btn btn-sm btn-light" href="{{ route('catalog.index') }}">ไปแคตตาล็อก</a></div>@endif
<form method="POST" action="{{ route('settings.web.update') }}" class="ux-form is-plain" novalidate>
    @csrf @method('PUT')
    <div class="ui-row c-2 dl-top">
        <div class="d-grid gap-3 min-w-0 align-content-start">
            <x-ui.card title="เปิดใช้งาน" icon="power"><div class="ux-fields">
                <x-ui.field name="on" label="เปิดหน้าเว็บให้ลูกค้าดู" type="switch" :value="setting('web.on') === '1' ? 1 : 0" hint="ขึ้นเฉพาะสินค้าที่เปิดแสดงไว้" wide />
                <x-ui.field name="workspace" label="ใช้สินค้าของพื้นที่" type="select" :opts="$spaces" :value="$space?->id" req hint="ลีดจากฟอร์มเข้าพื้นที่นี้ด้วย" />
                <x-ui.field name="owner" label="คนรับลีดจากเว็บ" type="select" :opts="$people" :value="setting('web.owner')" ph="ไม่กำหนด" hint="ไม่กำหนด ผู้จัดการมอบหมายเอง" />
                <x-ui.field name="vendor" label="แสดงชื่อบริษัทเจ้าของสินค้า" type="switch" :value="setting('web.vendor') === '1' ? 1 : 0" hint="ปิดไว้ถ้าไม่อยากให้ลูกค้าไปติดต่อเจ้าของโดยตรง" wide />
                <p class="small text-muted wide mb-0">คนที่เปิดโดเมนโดยไม่ได้เข้าสู่ระบบจะเห็นหน้าเว็บนี้ ทีมงานเข้าที่ {{ route('login') }}</p>
            </div></x-ui.card>
            <x-ui.card title="หน้าตา" icon="palette"><div class="ux-fields">
                <x-ui.field name="title" label="หัวเรื่องหน้าแรก" :value="setting('web.title')" max="80" ph="ระบบและบริการที่ช่วยให้ธุรกิจทำงานง่ายขึ้น" wide />
                <x-ui.field name="intro" label="ประโยคแนะนำ" :value="setting('web.intro')" max="200" hint="ขึ้นใต้หัวเรื่อง และในผลค้นหา Google" wide />
                <x-ui.field name="color" label="สีของหน้าเว็บ" en :value="setting('web.color')" max="7" ph="#1F6FEB" hint="เว้นว่างใช้สีของระบบ" />
                <p class="small text-muted wide mb-0">เปลี่ยนภาพใหญ่หน้าแรกได้ที่ <a href="{{ route('settings.images') }}">รูปภาพระบบ</a> โลโก้ใช้ของ <a href="{{ route('settings.org') }}">ข้อมูลองค์กร</a></p>
            </div></x-ui.card>
        </div>
        <div class="d-grid gap-3 min-w-0 align-content-start">
            <x-ui.card title="ช่องทางติดต่อ" icon="telephone"><div class="ux-fields">
                <x-ui.field name="phone" label="เบอร์โทร" :value="setting('web.phone')" max="40" :hint="setting('org.phone') ? 'เว้นว่างใช้ '.setting('org.phone') : ''" />
                <x-ui.field name="email" label="อีเมล" type="email" :value="setting('web.email')" max="120" :hint="setting('org.email') ? 'เว้นว่างใช้ '.setting('org.email') : ''" />
                <x-ui.field name="line" label="LINE" en :value="setting('web.line')" max="200" ph="@yourshop หรือลิงก์ lin.ee" />
                <x-ui.field name="facebook" label="Facebook" en :value="setting('web.facebook')" max="200" ph="https://facebook.com/..." />
                <x-ui.field name="hours" label="เวลาทำการ" :value="setting('web.hours')" max="200" ph="จันทร์ถึงศุกร์ 9.00 ถึง 18.00 น." wide />
            </div></x-ui.card>
            <x-ui.card title="ข้อความ" icon="file-text"><div class="ux-fields">
                <x-ui.field name="about" label="เกี่ยวกับเรา" type="textarea" rows="4" :value="setting('web.about')" max="2000" wide />
                <x-ui.field name="privacy" label="นโยบายความเป็นส่วนตัว" type="textarea" rows="4" :value="setting('web.privacy')" max="6000" hint="เว้นว่างใช้ข้อความตั้งต้น ให้ผู้รู้กฎหมายตรวจก่อนเปิดใช้จริง" wide />
            </div></x-ui.card>
        </div>
    </div>
    <div class="text-end mt-3"><button type="submit" class="btn btn-primary"><i class="bi bi-check-lg" aria-hidden="true"></i>บันทึก</button></div>
</form>
@endsection
