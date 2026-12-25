@extends('layouts.admin')

@section('title', 'บัญชีของฉัน')

@section('content')
<x-ui.head title="บัญชีของฉัน" icon="person-circle" :sub="$u->email.' · '.$u->roleLabel()" />

<div class="ui-row c-2">
    @unless ($u->must_change_password)
        <x-ui.card title="ข้อมูลติดต่อ" icon="person-lines-fill">
            <form method="POST" action="{{ route('account.update') }}" class="ux-form is-plain" novalidate>
                @csrf @method('PUT')
                <div class="ux-fields">
                    <x-ui.field name="name" label="ชื่อ" :value="$u->name" req max="120" wide />
                    <x-ui.field name="phone" label="เบอร์โทร" type="phone" :value="$u->phone" />
                    
                </div>
                <div class="text-end mt-3"><button type="submit" class="btn btn-soft">บันทึกข้อมูล</button></div>
            </form>
        </x-ui.card>
    @endunless
    <x-ui.card title="เปลี่ยนรหัสผ่าน" icon="key" id="password">
        <form method="POST" action="{{ route('account.password') }}" class="ux-form is-plain" novalidate>
            @csrf @method('PUT')
            <div class="ux-fields">
                <x-ui.field name="current_password" label="รหัสผ่านปัจจุบัน" type="password" req wide />
                <x-ui.field name="new_password" label="รหัสผ่านใหม่" type="password" hint="อย่างน้อย 8 ตัว" req />
                <x-ui.field name="new_password_confirmation" label="รหัสผ่านใหม่อีกครั้ง" type="password" req />
            </div>
            <div class="text-end mt-3"><button type="submit" class="btn btn-primary">เปลี่ยนรหัสผ่าน</button></div>
        </form>
    </x-ui.card>
</div>

@unless ($u->must_change_password)
    @include('account.notify')
    @include('account.calendar')
    <x-ui.card title="สิ่งที่บัญชีนี้ทำได้" icon="shield-check">
        <x-ui.facts :items="['อีเมลที่ใช้เข้าสู่ระบบ' => $u->email, 'พื้นที่ทำงาน' => $spaces->map(fn ($w) => $w->name.' ('.$u->roleLabel($w->id).')')->implode(', ')]" />
        <div class="d-flex flex-wrap gap-2 mt-3">
            @forelse ($can as [$label, $desc])<x-ui.pill tone="info" icon="check2">{{ $label }}</x-ui.pill>@empty<span class="text-muted">บทบาทนี้ยังไม่มีสิทธิ์จัดการทีม</span>@endforelse
        </div>
    </x-ui.card>
@endunless
@endsection
