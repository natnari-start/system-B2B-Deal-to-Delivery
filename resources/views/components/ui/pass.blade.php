@props(['name' => 'password', 'label' => 'รหัสผ่าน', 'auto' => 'current-password', 'hint' => ''])
{{-- ช่องรหัสผ่านพร้อมปุ่มดูรหัส ใช้ในหน้าก่อนเข้าสู่ระบบ (layouts/auth) --}}
<div class="mb-3">
    <label class="form-label" for="{{ $name }}">{{ $label }}</label>
    <div class="input-group has-validation">
        <input type="password" id="{{ $name }}" name="{{ $name }}" class="form-control @error($name) is-invalid @enderror" required autocomplete="{{ $auto }}">
        <button type="button" class="btn btn-light" data-eye aria-label="แสดงรหัสผ่าน" title="แสดงรหัสผ่าน"><i class="bi bi-eye"></i></button>
        @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    @if ($hint !== '')<div class="form-text">{{ $hint }}</div>@endif
</div>
