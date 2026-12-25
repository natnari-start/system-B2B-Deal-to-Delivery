@extends('install.layout', ['title' => 'ไฟล์ระบบเก่ากว่าข้อมูล | DealOne', 'step' => 0, 'brandSub' => 'ระบบขาย B2B'])

@section('content')
<div class="inst-head">
    <div class="eyebrow">ระบบหยุดไว้ชั่วคราว</div>
    <h1>ไฟล์ที่อัปโหลดเก่ากว่าข้อมูล</h1>
    <p>ไฟล์ระบบบนโฮสต์เป็นเวอร์ชันเก่ากว่าฐานข้อมูล ระบบจึงหยุดไว้ก่อนเพื่อไม่ให้ข้อมูลเสียหาย ข้อมูลยังอยู่ครบ</p>
</div>

<div class="inst-card">
    <div class="d-flex align-items-center gap-2 flex-wrap mb-2">
        <span class="ver-pill">ไฟล์ระบบ v{{ $code }}</span><i class="bi bi-arrow-left-right"></i><span class="ver-pill to">ข้อมูล v{{ $data }}</span>
    </div>
    <div class="text-muted small">มักเกิดจากอัปโหลดไฟล์ zip ชุดเก่าทับชุดใหม่</div>
</div>

<div class="inst-card">
    <h2><i class="bi bi-tools"></i>วิธีแก้</h2>
    <div class="req-row"><i class="bi bi-1-circle-fill" style="color:var(--sb-primary)"></i><span class="t">อัปโหลดไฟล์ zip เวอร์ชัน <b>v{{ $data }}</b> หรือใหม่กว่า ทับลงโฟลเดอร์เดิม แล้ว Extract</span></div>
    <div class="req-row"><i class="bi bi-2-circle-fill" style="color:var(--sb-primary)"></i><span class="t">กดปุ่มลองอีกครั้งด้านล่าง ระบบจะกลับมาใช้งานได้ทันที</span></div>
    <div class="req-row"><i class="bi bi-3-circle-fill" style="color:var(--sb-primary)"></i><span class="t">ถ้าตั้งใจย้อนเวอร์ชัน ให้นำไฟล์สำรองฐานข้อมูลของเวอร์ชันนั้นกลับมาใช้ก่อน หรือติดต่อผู้ดูแลระบบ</span></div>
</div>
<div class="inst-actions"><span></span><a href="{{ url()->current() }}" class="btn btn-primary btn-lg"><i class="bi bi-arrow-repeat"></i>ลองอีกครั้ง</a></div>
@endsection
