@extends('layouts.admin')

@section('title', 'ข้อมูลองค์กรและโลโก้')

@section('content')
<x-ui.head title="ข้อมูลองค์กรและโลโก้" icon="building" sub="ใช้บนเมนู หน้าเข้าสู่ระบบ และอีเมลที่ระบบส่ง" />

<form method="POST" action="{{ route('settings.org.update') }}" class="ux-form is-plain" enctype="multipart/form-data" novalidate>
    @csrf @method('PUT')
    <div class="ui-row c-8-4">
        <x-ui.card title="ข้อมูลองค์กร" icon="building">
            <div class="ux-fields">
                <x-ui.field name="name" label="ชื่อองค์กร" :value="setting('org.name')" req max="120" />
                <x-ui.field name="phone" label="เบอร์โทร" type="phone" :value="setting('org.phone')" />
                <x-ui.field name="email" label="อีเมล" type="email" :value="setting('org.email')" />
                <x-ui.field name="address" label="ที่อยู่" type="textarea" :value="setting('org.address')" max="500" />
            </div>
        </x-ui.card>
        <x-ui.card title="โลโก้" icon="image">
            @if ($logo)
                <div class="text-center mb-3"><img src="{{ public_file($logo) }}" alt="โลโก้องค์กร" style="max-width:100%;max-height:120px;object-fit:contain"></div>
            @endif
            <x-ui.field name="logo" label="เลือกรูปใหม่" type="file" accept="image/png,image/jpeg,image/webp" hint="PNG JPG หรือ WebP ไม่เกิน 2 MB รูปสี่เหลี่ยมจัตุรัสสวยที่สุด" />
            @if ($logo)<x-ui.field name="remove_logo" label="ลบโลโก้ปัจจุบัน" type="switch" class="mt-3" />@endif
        </x-ui.card>
    </div>
    <div class="text-end mt-3"><button type="submit" class="btn btn-primary"><i class="bi bi-check-lg" aria-hidden="true"></i>บันทึกข้อมูลองค์กร</button></div>
</form>
@endsection
