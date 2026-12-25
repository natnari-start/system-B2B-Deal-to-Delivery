@extends('layouts.auth')

@section('title', 'ลืมรหัสผ่าน')

@section('card')
<h2>ลืมรหัสผ่าน</h2>
@if (session('sent'))
    <div class="alert alert-success" role="status"><i class="bi bi-envelope-check me-1"></i>ถ้าอีเมลนี้มีบัญชีอยู่ ลิงก์ตั้งรหัสใหม่จะไปถึงในไม่กี่นาที</div>
    <p>ไม่เห็นอีเมล ให้ดูในกล่องขยะ ถ้ายังไม่มี แจ้งเจ้าของระบบให้ออกลิงก์ให้</p>
@elseif ($on)
    <p class="sub">ใส่อีเมลที่ใช้เข้าสู่ระบบ เราจะส่งลิงก์ตั้งรหัสใหม่ให้</p>
    <form method="POST" action="{{ route('password.email') }}" data-once>
        @csrf
        <div class="mb-3">
            <label class="form-label" for="email">อีเมล</label>
            <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" autofocus required autocomplete="username">
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-send"></i>ส่งลิงก์</button>
    </form>
@else
    <p>ระบบยังไม่ได้ตั้งอีเมล แจ้งเจ้าของระบบให้ออกลิงก์ตั้งรหัสผ่านให้ที่ ตั้งค่า แล้วเลือก บัญชีผู้ใช้</p>
@endif
<p class="text-center mt-3 mb-0"><a class="d-inline-block py-2" href="{{ route('login') }}">กลับไปเข้าสู่ระบบ</a></p>
@endsection
