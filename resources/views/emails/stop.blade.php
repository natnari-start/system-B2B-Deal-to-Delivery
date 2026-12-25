@extends('layouts.base')

@section('superapp', '1')
@section('title', 'ไม่รับการติดต่อ')

{{-- หน้าสำหรับลูกค้า มีแค่ชื่อองค์กรกับปุ่มเดียว ไม่มีข้อความของระบบภายใน --}}
@section('body')
@php $org = setting('org.name', config('dealone.name')); $logo = setting('org.logo') ? public_file(setting('org.logo')) : null; @endphp
<main class="dl-stop"><div class="ui-card">
    @if ($logo)<img src="{{ $logo }}" alt="">@endif
    <p class="text-muted mb-2">{{ $org }}</p>
    @if ($done)
        <h1>เราจะไม่ติดต่อคุณอีก</h1><p class="mb-0">ปิดเบอร์และอีเมลของคุณแล้ว มีผลทันที ปิดหน้านี้ได้เลย</p>
    @else
        <h1>ไม่ต้องการให้ติดต่ออีก</h1><p>กดปุ่มด้านล่าง แล้วเราจะไม่โทรและไม่ส่งอีเมลถึงคุณอีก ไม่ต้องกรอกข้อมูลใด ๆ</p>
        <form method="POST" action="{{ route('stop.do', $token) }}"><button type="submit" class="btn btn-primary btn-lg w-100">ยืนยัน ไม่ต้องติดต่อมาอีก</button></form>
    @endif
</div></main>
@endsection
