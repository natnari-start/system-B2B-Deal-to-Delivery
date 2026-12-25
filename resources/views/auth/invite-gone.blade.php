@extends('layouts.auth')

@section('title', 'ลิงก์เชิญใช้ไม่ได้')

@section('card')
<h2>ลิงก์เชิญนี้ใช้ไม่ได้แล้ว</h2>
<p>{{ ['accepted' => 'มีคนใช้ลิงก์นี้เข้าร่วมไปแล้ว ถ้าเป็นคุณ เข้าสู่ระบบได้เลย', 'expired' => 'ลิงก์หมดอายุแล้ว แจ้งคนที่เชิญให้ออกลิงก์ใหม่'][$state] ?? 'คำเชิญถูกยกเลิก หรือมีลิงก์ใหม่กว่านี้ ถามคนที่เชิญอีกครั้ง' }}</p>
<a class="btn btn-primary w-100" href="{{ route('login') }}"><i class="bi bi-box-arrow-in-right"></i>ไปหน้าเข้าสู่ระบบ</a>
@endsection
