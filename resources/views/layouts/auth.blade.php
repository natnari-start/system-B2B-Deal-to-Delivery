@extends('layouts.base')

@section('superapp', '1')

@section('body')
@php $org = setting('org.name', config('dealone.name')); $logo = setting('org.logo') ? public_file(setting('org.logo')) : null; @endphp
<div class="auth-wrap">
    <section class="auth-art" aria-hidden="true">
        <div class="brand">
            <span class="logo">@if ($logo)<img src="{{ $logo }}" alt="">@else<i class="bi bi-briefcase-fill"></i>@endif</span>
            <span class="min-w-0"><strong>{{ $org }}</strong><small>{{ config('dealone.tagline') }}</small></span>
        </div>
        <img src="{{ \App\Support\Artwork::url('login') }}" alt="" class="art" onerror="this.onerror=null;this.src='{{ \App\Support\Artwork::base('login') }}'">
        <h1>รู้ก่อนโทร<br>ปิดดีลด้วยหลักฐาน</h1>
        <p>ข้อมูลลูกค้า การติดต่อ และดีลของทั้งทีมอยู่ที่เดียว</p>
    </section>
    <section class="auth-form">
        <div class="auth-card">
            <div class="d-lg-none text-center mb-4">
                @if ($logo)<img src="{{ $logo }}" alt="โลโก้" class="auth-mobile-logo">@endif
                <div class="fw-semibold mt-2">{{ $org }}</div>
            </div>
            @yield('card')
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-eye]').forEach(function (b) { b.addEventListener('click', function () {
    var i = b.parentNode.querySelector('input'), show = i.type === 'password';
    i.type = show ? 'text' : 'password';
    b.querySelector('i').className = 'bi bi-' + (show ? 'eye-slash' : 'eye');
    b.setAttribute('aria-label', show ? 'ซ่อนรหัสผ่าน' : 'แสดงรหัสผ่าน');
}); });
</script>
@endpush
