@extends('layouts.admin')

@section('title', 'สีของระบบ')

@section('content')
<x-ui.head title="สีของระบบ" icon="palette" sub="เลือกสีหลักสีเดียว ระบบปรับสีปุ่ม เมนู และไอคอนให้ทั้งชุด" />
<form method="POST" action="{{ route('settings.appearance.update') }}" data-once id="themeForm">
    @csrf
    @method('PUT')

    <div class="card mb-3">
        <div class="card-body">
            <div class="theme-grid">
                @foreach ($presets as $key => $p)
                    @php $sw = $theme->swatch($key); @endphp
                    <label class="theme-choice">
                        <input type="radio" name="theme" value="{{ $key }}" data-hex="{{ $sw['primary'] }}" @checked(old('theme', $current['key']) === $key)>
                        <div class="theme-mock">
                            <div class="rail"><i style="background:{{ $sw['primary'] }}"></i><i style="background:{{ $sw['soft'] }}"></i></div>
                            <div class="body"><div class="card-m"></div><div class="btn-m" style="background:{{ $sw['primary'] }}"></div></div>
                        </div>
                        <div class="theme-name">{{ $p['label'] }}</div>
                        <div class="theme-note">{{ $p['note'] }}</div>
                    </label>
                @endforeach
                <label class="theme-choice">
                    <input type="radio" name="theme" value="custom" @checked(old('theme', $current['key']) === 'custom')>
                    <div class="theme-mock align-items-center justify-content-center">
                        <input type="color" name="theme_color" class="form-control form-control-color" id="themeColor"
                               value="{{ old('theme_color', $current['key'] === 'custom' ? $current['hex'] : '#1F6FEB') }}" aria-label="เลือกสีเอง">
                    </div>
                    <div class="theme-name">เลือกสีเอง</div>
                    <div class="theme-note">สีอ่อนเกินระบบจะกดให้เข้มขึ้น</div>
                </label>
            </div>
            @error('theme_color')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header">ตัวอย่างก่อนบันทึก</div>
        <div class="card-body d-flex flex-wrap gap-2 align-items-center" id="themePreview">
            <button type="button" class="btn btn-primary"><i class="bi bi-check2"></i>ปุ่มหลัก</button>
            <button type="button" class="btn btn-soft">ปุ่มรอง</button>
            <span class="badge rounded-pill text-bg-primary">ป้ายสถานะ</span>
            <a href="#" onclick="return false">ลิงก์ตัวอย่าง</a>
            <span class="app-ico tile-primary" style="width:44px;height:44px;border-radius:14px;font-size:1.1rem"><i class="bi bi-palette"></i></span>
        </div>
    </div>

    <div class="d-flex justify-content-end">
        <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i>บันทึกสีของระบบ</button>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    // ดูตัวอย่างทันทีบนหน้านี้ (ยังไม่บันทึก): เปลี่ยนตัวแปร --sb-primary ของหน้า
    function hexToRgb(h) { var n = parseInt(h.slice(1), 16); return [(n >> 16) & 255, (n >> 8) & 255, n & 255]; }
    function mix(h, t, w) { var a = hexToRgb(h), b = hexToRgb(t); return 'rgb(' + a.map(function (v, i) { return Math.round(v + (b[i] - v) * w); }).join(',') + ')'; }
    function apply(hex) {
        if (!/^#[0-9a-f]{6}$/i.test(hex)) return;
        var r = document.documentElement.style, rgb = hexToRgb(hex).join(', ');
        r.setProperty('--sb-primary', hex); r.setProperty('--sb-primary-rgb', rgb); r.setProperty('--bs-primary-rgb', rgb);
        r.setProperty('--sb-primary-600', mix(hex, '#000000', .1)); r.setProperty('--sb-primary-700', mix(hex, '#000000', .27));
        r.setProperty('--sb-primary-50', mix(hex, '#ffffff', .93)); r.setProperty('--sb-primary-100', mix(hex, '#ffffff', .86));
        r.setProperty('--sb-primary-200', mix(hex, '#ffffff', .72));
        r.setProperty('--sb-grad-from', mix(hex, '#ffffff', .22)); r.setProperty('--sb-grad-to', hex);
    }
    var form = document.getElementById('themeForm');
    form.addEventListener('change', function (e) {
        if (e.target.name === 'theme') apply(e.target.value === 'custom' ? document.getElementById('themeColor').value : e.target.dataset.hex);
    });
    document.getElementById('themeColor').addEventListener('input', function () {
        form.querySelector('input[name=theme][value=custom]').checked = true;
        apply(this.value);
    });
})();
</script>
@endpush
