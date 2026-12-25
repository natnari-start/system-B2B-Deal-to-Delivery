@extends('layouts.admin')

@section('title', 'เชื่อมกับ Notion')

@section('content')
<x-ui.head title="เชื่อมกับ Notion" icon="journal-arrow-down" sub="ใช้ดึงบทของคู่มือขายมาเป็นร่าง ไม่เชื่อมก็แก้คู่มือในระบบได้ครบ" />
<div class="ui-row c-8-4 dl-top">
    <x-ui.card title="รหัสเชื่อมต่อ" icon="key">
        <x-slot:more>@if ($on)<x-ui.pill tone="success" icon="check2">เชื่อมแล้ว</x-ui.pill>@else<x-ui.pill tone="muted">ยังไม่เชื่อม</x-ui.pill>@endif</x-slot:more>
        @if ($on)<p>ใช้การเชื่อมต่อชื่อ <b>{{ $name }}</b></p>@endif
        <form method="POST" action="{{ route('settings.notion.update') }}" class="ux-form is-plain" novalidate>
            @csrf @method('PUT')
            <div class="ux-fields"><x-ui.field name="token" label="รหัสเชื่อมต่อ" type="password" max="200" req wide :hint="$on ? 'เก็บไว้แล้ว ใส่ใหม่เมื่อต้องการเปลี่ยน' : 'เก็บแบบเข้ารหัส ไม่แสดงซ้ำ ระบบตรวจกับ Notion ก่อนบันทึก'" /></div>
            <div class="dl-acts mt-3"><button type="submit" class="btn btn-primary"><i class="bi bi-check-lg" aria-hidden="true"></i>ตรวจและบันทึก</button>@if ($on)<button type="button" class="btn btn-light" data-ux-post="{{ route('settings.notion.off') }}" data-ask="เลิกเชื่อมกับ Notion ?" data-ask-text="ระบบลืมรหัส คู่มือที่นำเข้ามายังใช้ได้ตามเดิม">เลิกเชื่อม</button>@endif</div>
        </form>
    </x-ui.card>
    <x-ui.card title="ทำอย่างไร" icon="lightbulb">
        <ol class="dl-ol mb-0"><li>เข้า Notion หน้าจัดการการเชื่อมต่อ แล้วสร้างการเชื่อมต่อใหม่ของทีม</li><li>เปิดเฉพาะสิทธิ์อ่านเนื้อหา แล้วคัดลอกรหัสลับมาวางที่นี่</li><li>เปิดหน้าที่จะดึงใน Notion แล้วเพิ่มการเชื่อมต่อนี้ให้หน้านั้น</li><li>กลับมาที่เมนูคู่มือขาย เปิดร่าง แล้วกดนำเข้าจาก Notion</li></ol>
    </x-ui.card>
</div>
@endsection
