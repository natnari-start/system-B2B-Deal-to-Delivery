@extends('layouts.admin')

@section('title', 'รูปภาพระบบ')

@section('content')
<x-ui.head title="รูปภาพระบบ" icon="images" sub="ภาพใหญ่ที่ทีมงานเห็นทุกวัน ใช้รูปขององค์กรแทนได้" />
<form method="POST" action="{{ route('settings.images.update') }}" class="ux-form is-plain" enctype="multipart/form-data" novalidate>
    @csrf @method('PUT')
    <div class="ui-row c-2 dl-top">
        @foreach (\App\Support\Artwork::SLOTS as $k => [$name, $desc])
            <x-ui.card :title="$name" icon="image">
                <div class="dl-art"><img src="{{ \App\Support\Artwork::url($k) }}" data-art="{{ $k }}" alt="รูป{{ $name }}ที่ใช้อยู่"></div>
                <div class="ux-fields">
                    <x-ui.field :name="$k" label="เลือกรูปใหม่" type="file" accept="image/png,image/jpeg,image/webp" :hint="$desc.' ไม่เกิน 8 MB'" />
                    @if (setting('artwork.'.$k))<x-ui.field :name="'reset_'.$k" label="กลับไปใช้รูปเริ่มต้น" type="switch" />@endif
                </div>
            </x-ui.card>
        @endforeach
    </div>
    <div class="d-flex flex-wrap gap-3 justify-content-between align-items-center mt-3"><span class="small text-muted">โลโก้แก้ที่ <a href="{{ route('settings.org') }}">ข้อมูลองค์กรและโลโก้</a></span><button type="submit" class="btn btn-primary"><i class="bi bi-check-lg" aria-hidden="true"></i>บันทึกรูปภาพ</button></div>
</form>
@endsection

@push('scripts')
<script>
document.addEventListener('change', function (ev) {
    var f = ev.target; if (f.type !== 'file' || !f.files[0]) return;
    var img = document.querySelector('[data-art="' + f.name + '"]'); if (!img) return;
    if (f.files[0].size > 8 * 1024 * 1024) { window.UX.toast('รูปใหญ่เกิน 8 MB เลือกรูปที่เล็กลง', { tone: 'danger' }); f.value = ''; return; }
    var u = URL.createObjectURL(f.files[0]); img.onload = function () { URL.revokeObjectURL(u); }; img.src = u;
});
</script>
@endpush
