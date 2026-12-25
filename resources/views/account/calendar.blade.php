@php $w = $cal ? preg_replace('/^https?/', 'webcal', $cal) : null; @endphp
<x-ui.card title="ปฏิทินในมือถือ" icon="calendar3" id="calendar">
    <p>งานที่คุณรับผิดชอบขึ้นในปฏิทินของเครื่องเอง ดูได้อย่างเดียว แก้ที่ระบบนี้แล้วมือถือตามทีหลัง</p>
    @if ($cal)
        <div class="dl-cal-link"><input class="form-control" readonly value="{{ $cal }}" aria-label="ลิงก์ปฏิทินส่วนตัว"><button type="button" class="btn btn-light" data-dl-copy="{{ $cal }}"><i class="bi bi-copy" aria-hidden="true"></i>คัดลอก</button></div>
        <div class="d-flex flex-wrap gap-2 mt-3">
            <a class="btn btn-primary" href="{{ $w }}"><i class="bi bi-apple" aria-hidden="true"></i>เพิ่มใน iPhone หรือ Mac</a>
            <a class="btn btn-soft" href="https://calendar.google.com/calendar/r?cid={{ urlencode($w) }}" target="_blank" rel="noopener"><i class="bi bi-google" aria-hidden="true"></i>เพิ่มใน Google ปฏิทิน</a>
        </div>
        <div class="ux-note t-warning mt-3"><i class="bi bi-shield-lock" aria-hidden="true"></i><span class="grow"><b>ลิงก์นี้เป็นของคุณคนเดียว</b> ใครได้ไปก็เห็นชื่องานและชื่อบริษัท ถ้าหลุดให้กดเปลี่ยนลิงก์</span></div>
        <div class="d-flex flex-wrap gap-2">
            <form method="POST" action="{{ route('account.calendar') }}" data-confirm="เปลี่ยนลิงก์แล้วต้องเพิ่มในมือถือใหม่ ลิงก์เดิมใช้ไม่ได้อีก">@csrf<button class="btn btn-light">เปลี่ยนลิงก์</button></form>
            <form method="POST" action="{{ route('account.calendar.drop') }}">@csrf @method('DELETE')<button class="btn btn-ghost text-danger">ปิดลิงก์</button></form>
        </div>
        <p class="text-muted mb-0 mt-3">Google ดึงข้อมูลตามรอบของเขาเอง งานใหม่อาจใช้เวลาหลายชั่วโมงกว่าจะขึ้น เรื่องด่วนดูที่ปฏิทินของระบบ</p>
    @else
        <form method="POST" action="{{ route('account.calendar') }}">@csrf<button class="btn btn-soft"><i class="bi bi-link-45deg" aria-hidden="true"></i>สร้างลิงก์ปฏิทิน</button></form>
    @endif
</x-ui.card>
