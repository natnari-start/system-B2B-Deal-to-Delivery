@extends('layouts.admin')

@section('title', 'อีเมลของระบบ')

@section('content')
<x-ui.head title="อีเมลของระบบ" icon="envelope-at" sub="ใช้ส่งคำเชิญและลิงก์ลืมรหัสผ่าน ไม่ตั้งก็ใช้ระบบได้ โดยคัดลอกลิงก์ไปส่งเอง" />
<div class="ui-row c-8-4 dl-top">
    <x-ui.card title="เซิร์ฟเวอร์ SMTP" icon="hdd-network">
        <x-slot:more>@if ($on)<x-ui.pill tone="success" icon="check2">ตั้งแล้ว</x-ui.pill>@else<x-ui.pill tone="muted">ยังไม่ตั้ง</x-ui.pill>@endif</x-slot:more>
        <form method="POST" action="{{ route('settings.mail.update') }}" class="ux-form is-plain" novalidate>
            @csrf @method('PUT')
            <div class="ux-fields">
                <x-ui.field name="host" label="Host" :value="setting('mail.host')" req en max="190" ph="smtp.gmail.com" />
                <x-ui.field name="enc" label="การเข้ารหัส" type="select" :opts="\App\Services\Email\Postman::ENC" :value="setting('mail.enc', 'tls')" req />
                <x-ui.field name="port" label="พอร์ต" en max="5" :value="setting('mail.port', '587')" req />
                <x-ui.field name="user" label="ชื่อผู้ใช้" :value="setting('mail.user')" en max="190" />
                <x-ui.field name="pass" label="รหัสผ่าน" type="password" max="300" :hint="$has ? 'เก็บไว้แล้ว ใส่ใหม่เมื่อต้องการเปลี่ยน' : 'เก็บแบบเข้ารหัส ไม่แสดงซ้ำ'" />
                <x-ui.field name="from" label="อีเมลผู้ส่ง" type="email" :value="setting('mail.from')" req max="120" hint="ควรเป็นบัญชีเดียวกับชื่อผู้ใช้" />
                <x-ui.field name="name" label="ชื่อผู้ส่ง" :value="setting('mail.name')" max="120" :ph="setting('org.name')" />
            </div>
            <div class="dl-acts mt-3"><button type="submit" class="btn btn-primary"><i class="bi bi-check-lg" aria-hidden="true"></i>บันทึกอีเมล</button>
                @if ($on)<button type="button" class="btn btn-light" data-ux-post="{{ route('settings.mail.test') }}"><i class="bi bi-send" aria-hidden="true"></i>ส่งทดสอบถึงฉัน</button><button type="button" class="btn btn-light" data-ux-post="{{ route('settings.mail.off') }}" data-ask="เลิกใช้อีเมลของระบบ ?" data-ask-text="ระบบลืมค่าทั้งหมดรวมรหัสผ่าน ใส่ใหม่ได้ทุกเมื่อ">เลิกใช้</button>@endif</div>
        </form>
    </x-ui.card>
    <x-ui.card title="ใส่ค่าอะไร" icon="lightbulb">
        <p><b>อีเมลของโฮสต์</b><br>สร้างบัญชีที่ cPanel เมนู Email Accounts แล้วดู Host กับพอร์ตที่ Connect Devices</p>
        <p><b>Gmail</b><br>smtp.gmail.com พอร์ต 587 แบบ TLS รหัสผ่านต้องเป็นรหัสผ่านสำหรับแอป ไม่ใช่รหัสของบัญชี Google</p>
        <p class="mb-0"><b>อีเมลตกกล่องขยะ</b><br>ตั้ง SPF และ DKIM ของโดเมนตามที่ผู้ให้บริการอีเมลบอก</p>
    </x-ui.card>
</div>
@endsection
