{{-- ขั้นตอนถัดไปและวันติดตาม ใช้ทั้งฟอร์มโทรและอีเมล --}}
<x-ui.field name="next_step" label="ขั้นตอนถัดไป" :value="$x->next_step" max="300" wide ph="เช่น โทรถามผลหลังลองใช้" />
<x-ui.field name="follow_on" label="วันติดตาม" type="date" :value="$x->follow_on" :min="$x->follow_on?->isPast() ? null : today()->toDateString()" />
<x-ui.field name="follow_kind" label="ใครกำหนดวันนี้" type="opts" :opts="\App\Models\Call::followKinds()" :value="$x->follow_kind ?? 'team'" />
