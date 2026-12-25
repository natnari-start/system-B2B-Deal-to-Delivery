@extends('layouts.auth')

@section('title', 'รับคำเชิญ')

@section('card')
<h2>เข้าร่วม {{ $i->workspace->name }}</h2>
<p class="sub">{{ $i->inviter?->name ?? 'เจ้าของระบบ' }} เชิญ {{ $i->email }} เป็น{{ $i->role->label }}</p>
@if ($other)
    <div class="alert alert-warning" role="alert"><i class="bi bi-person-x me-1"></i>ตอนนี้เข้าระบบอยู่ด้วยบัญชี {{ auth()->user()->email }} ซึ่งไม่ใช่อีเมลที่ถูกเชิญ</div>
    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-primary w-100"><i class="bi bi-box-arrow-right"></i>ออกจากระบบ แล้วเปิดลิงก์เชิญอีกครั้ง</button></form>
@elseif ($mine)
    <form method="POST" action="{{ route('invite.accept', $token) }}" data-once>@csrf<button class="btn btn-primary w-100"><i class="bi bi-check-lg"></i>เข้าร่วมทีม</button></form>
@elseif ($known)
    <p>อีเมลนี้มีบัญชีอยู่แล้ว เข้าสู่ระบบก่อน แล้วระบบพากลับมาหน้านี้</p>
    <a class="btn btn-primary w-100" href="{{ route('login') }}"><i class="bi bi-box-arrow-in-right"></i>เข้าสู่ระบบ</a>
@else
    <form method="POST" action="{{ route('invite.accept', $token) }}" data-once>
        @csrf
        <input type="hidden" value="{{ $i->email }}" autocomplete="username">
        @foreach ([['name', 'ชื่อที่ให้ทีมเห็น', 'name', true, 120], ['phone', 'เบอร์โทร (ไม่บังคับ)', 'tel', false, 20]] as [$n, $l, $a, $r, $m])
            <div class="mb-3"><label class="form-label" for="{{ $n }}">{{ $l }}</label><input id="{{ $n }}" name="{{ $n }}" class="form-control @error($n) is-invalid @enderror" value="{{ old($n) }}" maxlength="{{ $m }}" autocomplete="{{ $a }}" @required($r) @if ($n === 'phone') inputmode="tel" @endif>@error($n)<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        @endforeach
        <x-ui.pass label="ตั้งรหัสผ่าน" auto="new-password" hint="อย่างน้อย 8 ตัว" />
        <x-ui.pass name="password_confirmation" label="รหัสผ่านอีกครั้ง" auto="new-password" />
        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check-lg"></i>สร้างบัญชีและเข้าร่วม</button>
    </form>
@endif
@endsection
