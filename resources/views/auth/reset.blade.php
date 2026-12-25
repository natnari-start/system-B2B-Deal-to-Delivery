@extends('layouts.auth')

@section('title', 'ตั้งรหัสผ่านใหม่')

@section('card')
<h2>ตั้งรหัสผ่านใหม่</h2>
<p class="sub">บัญชี {{ $email }}</p>
@error('email')<div class="alert alert-danger" role="alert">{{ $message }}</div>@enderror
<form method="POST" action="{{ route('password.update') }}" data-once>
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <input type="hidden" name="email" value="{{ $email }}" autocomplete="username">
    <x-ui.pass label="รหัสผ่านใหม่" auto="new-password" hint="อย่างน้อย 8 ตัว" />
    <x-ui.pass name="password_confirmation" label="รหัสผ่านใหม่อีกครั้ง" auto="new-password" />
    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check-lg"></i>บันทึกรหัสใหม่</button>
</form>
<p class="text-center mt-3 mb-0"><a class="d-inline-block py-2" href="{{ route('password.request') }}">ขอลิงก์ใหม่</a></p>
@endsection
