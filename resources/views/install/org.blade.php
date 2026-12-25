@extends('install.layout', ['title' => 'องค์กรและบัญชี | ติดตั้ง DealOne'])

@section('content')
@php
    $mode = old('mode', $org['mode'] ?? ($db['existing'] ? 'keep' : 'new'));
    $demo = (string) old('demo', isset($org['demo']) ? (int) $org['demo'] : 0);
@endphp
<div class="inst-head">
    <div class="eyebrow">ขั้นตอนที่ 3 จาก 4</div>
    <h1>ข้อมูลองค์กรและบัญชีเจ้าของ</h1>
    <p>เชื่อมต่อ {{ $db['server'] }} แล้ว กรอกข้อมูลด้านล่าง แก้ไขภายหลังได้ในหน้าตั้งค่า</p>
</div>

@if ($errors->any())
    <div class="alert alert-danger"><i class="bi bi-x-circle-fill"></i><div>กรอกข้อมูลยังไม่ครบหรือไม่ถูกต้อง ตรวจช่องที่มีข้อความสีแดง</div></div>
@endif

<form method="POST" action="{{ route('install.org.save') }}" id="orgForm" data-busy="กำลังเตรียมติดตั้ง" novalidate>
    @csrf
    @if ($db['existing'])
        <div class="inst-card">
            <h2><i class="bi bi-exclamation-triangle"></i>พบข้อมูล DealOne เดิมในฐานข้อมูลนี้</h2>
            <div class="choice-grid">
                <label class="choice"><input type="radio" name="mode" value="keep" @checked($mode === 'keep')><span class="ic"><i class="bi bi-arrow-repeat"></i></span>
                    <span><b>ใช้ข้อมูลเดิมต่อ</b><small>ไม่ลบอะไร ปรับตารางให้ตรงเวอร์ชันนี้ แล้วเข้าด้วยบัญชีเดิม</small></span></label>
                <label class="choice danger"><input type="radio" name="mode" value="wipe" @checked($mode === 'wipe')><span class="ic"><i class="bi bi-trash3"></i></span>
                    <span><b>ลบข้อมูลเดิมทั้งหมด</b><small>ล้างทุกตารางแล้วติดตั้งใหม่ กู้คืนไม่ได้</small></span></label>
            </div>
            <div class="mt-3 {{ $mode === 'wipe' ? '' : 'd-none' }}" id="wipeBox">
                <label class="form-label" for="confirm">พิมพ์คำว่า <b>ลบทั้งหมด</b> เพื่อยืนยัน</label>
                <input id="confirm" name="confirm" class="form-control @error('confirm') is-invalid @enderror" value="{{ old('confirm') }}" autocomplete="off">
                @error('confirm')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
    @else
        <input type="hidden" name="mode" value="new">
    @endif

    <div class="inst-card">
        <h2><i class="bi bi-globe2"></i>ที่อยู่เว็บของระบบ</h2>
        <input name="app_url" class="form-control @error('app_url') is-invalid @enderror" value="{{ old('app_url', $org['app_url'] ?? $appUrl) }}" inputmode="url">
        @error('app_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">ใช้สร้างลิงก์ของระบบ ถ้าโดเมนมี SSL ให้ขึ้นต้นด้วย https://</div>
    </div>

    <div id="newBox" class="{{ $mode === 'keep' ? 'd-none' : '' }}">
        <div class="inst-card">
            <h2><i class="bi bi-building"></i>องค์กรของคุณ</h2>
            <div class="row g-3">
                <div class="col-sm-7"><label class="form-label req" for="org_name">ชื่อองค์กร</label><input id="org_name" name="org_name" class="form-control @error('org_name') is-invalid @enderror" value="{{ old('org_name', $org['org_name'] ?? '') }}" maxlength="120">@error('org_name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-sm-5"><label class="form-label req" for="space_name">ชื่อพื้นที่ทำงานแรก</label><input id="space_name" name="space_name" class="form-control @error('space_name') is-invalid @enderror" value="{{ old('space_name', $org['space_name'] ?? 'ทีมขายหลัก') }}" maxlength="120">@error('space_name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            </div>
        </div>

        <div class="inst-card">
            <h2><i class="bi bi-person-badge"></i>บัญชีเจ้าของระบบ</h2>
            <div class="row g-3">
                <div class="col-sm-6"><label class="form-label req" for="owner_name">ชื่อ</label><input id="owner_name" name="owner_name" class="form-control @error('owner_name') is-invalid @enderror" value="{{ old('owner_name', $org['owner_name'] ?? '') }}" autocomplete="name">@error('owner_name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-sm-6"><label class="form-label req" for="email">อีเมล (ใช้เข้าสู่ระบบ)</label><input id="email" name="email" type="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $org['email'] ?? '') }}" autocomplete="username" autocapitalize="none" spellcheck="false">@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-12"><label class="form-label" for="phone">เบอร์โทร</label><input id="phone" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $org['phone'] ?? '') }}" inputmode="tel" >@error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-sm-6"><label class="form-label req" for="password">รหัสผ่าน</label>
                    <div class="input-group has-validation"><input id="password" name="password" type="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" minlength="8"><button type="button" class="btn btn-light" data-eye="password" aria-label="แสดงรหัสผ่าน"><i class="bi bi-eye"></i></button>@error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="form-text">อย่างน้อย 8 ตัว</div></div>
                <div class="col-sm-6"><label class="form-label req" for="password_confirmation">ยืนยันรหัสผ่าน</label><input id="password_confirmation" name="password_confirmation" type="password" class="form-control" autocomplete="new-password"></div>
            </div>
        </div>

        <div class="inst-card">
            <h2><i class="bi bi-stars"></i>เริ่มต้นแบบไหน</h2>
            <div class="choice-grid">
                <label class="choice"><input type="radio" name="demo" value="0" @checked($demo !== '1')><span class="ic"><i class="bi bi-briefcase"></i></span>
                    <span><b>เริ่มใช้จริง</b><small>ข้อมูลว่าง มีพื้นที่ทำงานแรกและบัญชีเจ้าของ แล้วเชิญทีมเอง</small></span></label>
                <label class="choice"><input type="radio" name="demo" value="1" @checked($demo === '1')><span class="ic"><i class="bi bi-magic"></i></span>
                    <span><b>มีข้อมูลตัวอย่าง</b><small>2 พื้นที่ทำงาน และบัญชีตัวอย่าง 5 คน ไว้ลองสิทธิ์ก่อน</small></span></label>
            </div>
        </div>
    </div>

    <div class="inst-actions">
        <a href="{{ route('install.database') }}" class="btn btn-light btn-lg"><i class="bi bi-arrow-left"></i>ย้อนกลับ</a>
        <button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-rocket-takeoff"></i>เริ่มติดตั้ง</button>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
  const f = document.getElementById('orgForm');
  f.querySelectorAll('[name=mode]').forEach((r) => r.addEventListener('change', () => {
    const m = f.querySelector('[name=mode]:checked')?.value;
    document.getElementById('newBox').classList.toggle('d-none', m === 'keep');
    document.getElementById('wipeBox')?.classList.toggle('d-none', m !== 'wipe');
  }));
})();
</script>
@endpush
