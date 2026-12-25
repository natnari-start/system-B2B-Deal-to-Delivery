@extends('layouts.auth')

@section('title', 'เข้าสู่ระบบ')

@section('card')
<h2>เข้าสู่ระบบ</h2>
<p class="sub">ใช้อีเมลที่ได้รับเชิญ</p>
@if (session('error'))<div class="alert alert-danger" role="alert"><i class="bi bi-exclamation-triangle me-1"></i>{{ session('error') }}</div>@endif
@if (session('done'))<div class="alert alert-success" role="status"><i class="bi bi-check-circle me-1"></i>{{ session('done') }}</div>@endif
<form method="POST" action="{{ route('login') }}" data-once>
    @csrf
    <div class="mb-3">
        <label class="form-label" for="email">อีเมล</label>
        <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" autofocus required autocomplete="username" autocapitalize="none" spellcheck="false">
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <x-ui.pass />
    <label class="form-check mb-3 py-1"><input type="checkbox" name="remember" class="form-check-input" value="1"><span class="form-check-label">จำการเข้าสู่ระบบในเครื่องนี้</span></label>
    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-box-arrow-in-right"></i>เข้าสู่ระบบ</button>
</form>
<p class="text-center mt-3 mb-0"><a class="d-inline-block py-2" href="{{ route('password.request') }}">ลืมรหัสผ่าน</a></p>
@if (\App\Support\Storefront::on())<p class="text-center mb-0"><a class="d-inline-block py-2" href="{{ route('shop.index') }}"><i class="bi bi-globe2 me-1" aria-hidden="true"></i>ดูหน้าเว็บสินค้า</a></p>@endif
@endsection
