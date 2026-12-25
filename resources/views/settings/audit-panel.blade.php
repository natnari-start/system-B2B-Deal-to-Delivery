@php
    $names = ['value' => 'มูลค่า', 'stage' => 'ขั้น', 'amount' => 'จำนวนเงิน', 'company' => 'ชื่อบริษัท', 'industry_id' => 'อุตสาหกรรม', 'website' => 'เว็บไซต์', 'about' => 'รายละเอียด', 'current_system' => 'ระบบที่ใช้อยู่', 'source' => 'แหล่งที่มา', 'source_note' => 'รายละเอียดที่มา', 'note' => 'โน้ต', 'opener' => 'ประโยคเปิดสาย', 'questions' => 'คำถาม', 'owner_id' => 'ผู้ดูแล', 'status' => 'สถานะ', 'title' => 'ตำแหน่ง', 'role' => 'บทบาทในการซื้อ', 'origin' => 'ได้ข้อมูลจาก', 'is_main' => 'ผู้ติดต่อหลัก', 'vendor_id' => 'บริษัทเจ้าของ', 'product_category_id' => 'หมวด', 'provider' => 'ผู้ให้บริการ', 'price_text' => 'ราคา', 'detail' => 'ทำอะไรได้', 'fit' => 'เหมาะกับใคร'] + __('validation.attributes') + ['is_active' => 'สถานะ', 'must_change_password' => 'ต้องตั้งรหัสใหม่', 'code' => 'รหัส', 'about' => 'รายละเอียด', 'is_owner' => 'เจ้าของระบบ', 'role_id' => 'บทบาท', 'host' => 'Host', 'port' => 'พอร์ต', 'enc' => 'การเข้ารหัส', 'user' => 'ชื่อผู้ใช้ SMTP', 'pass' => 'รหัสผ่าน SMTP', 'from' => 'อีเมลผู้ส่ง', 'granted' => 'เปิดสิทธิ์', 'revoked' => 'ปิดสิทธิ์', 'ui.theme' => 'ชุดสี', 'ui.theme_color' => 'สีที่เลือกเอง', 'org.name' => 'ชื่อองค์กร'];
    $label = fn ($k) => $names[$k] ?? $names[\Illuminate\Support\Str::after($k, '.')] ?? $k;
    $show = fn ($k, $v) => $v === null || $v === '' ? 'ว่าง' : ($k === 'org.logo' ? 'รูปโลโก้' : (is_bool($v) ? ($v ? 'ใช่' : 'ไม่ใช่') : $v));
@endphp
<div class="ui-panel-head">
    <span class="ui-head-ico"><i class="bi bi-{{ $log->group()[1] }}" aria-hidden="true"></i></span>
    <div class="min-w-0"><h3>{{ $log->description }}</h3></div>
</div>
<x-ui.facts :items="['ผู้ใช้' => $log->user_name ?? 'ระบบ', 'เวลา' => \App\Support\Ui\Ui::date($log->created_at, 'time'), 'เรื่อง' => $log->group()[0], 'พื้นที่ทำงาน' => $log->workspace?->name ?? 'ทั้งระบบ', 'IP' => $log->ip]" />
@if ($log->changes)
    <h4 class="h6 fw-bold mt-3 mb-2">สิ่งที่เปลี่ยน</h4>
    <ul class="ux-todo">
        @foreach ($log->changes as $k => $c)
            <li><span class="min-w-0"><b>{{ $label($k) }}</b><small class="text-break">{{ $show($k, $c['old']) }} <i class="bi bi-arrow-right" aria-label="เปลี่ยนเป็น"></i> {{ $show($k, $c['new']) }}</small></span></li>
        @endforeach
    </ul>
@endif
