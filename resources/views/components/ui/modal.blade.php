@props(['id', 'title', 'action' => '', 'method' => 'POST', 'ok' => 'บันทึก', 'icon' => 'check-lg', 'size' => '', 'files' => false, 'no' => 'ยกเลิก'])
{{--
    ฟอร์มใน modal ตัวเดียวใช้ทั้งเพิ่มและแก้ไข ส่งแบบไม่เปลี่ยนหน้า (superapp.js) ผิดพลาดหน้าต่างยังเปิดและข้อมูลยังอยู่
    เปิดด้วยปุ่ม data-ux-form="#id" แก้ไขให้ใส่ data-title data-action data-method data-values ที่ปุ่ม
--}}
<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}T" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable {{ $size !== '' ? 'modal-'.$size : '' }}">
        <form class="modal-content ux-mform" method="POST" action="{{ $action }}" novalidate @if ($files) enctype="multipart/form-data" @endif>
            @csrf
            @if (strtoupper($method) !== 'POST')<input type="hidden" name="_method" value="{{ strtoupper($method) }}">@endif
            <div class="modal-header"><h2 class="modal-title h5" id="{{ $id }}T">{{ $title }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิด"></button></div>
            <div class="modal-body"><div class="ux-fields">{{ $slot }}</div></div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ $no }}</button><button type="submit" class="btn btn-primary"><i class="bi bi-{{ $icon }}" aria-hidden="true"></i>{{ $ok }}</button></div>
        </form>
    </div>
</div>
