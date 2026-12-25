@extends('layouts.admin')

@section('title', $a->title)
@section('page-title', 'งานในปฏิทิน')
@section('no-page-head', '1')

@section('content')
@php $D = \App\Support\Ui\Ui::class; $T = \App\Models\Activity::TYPES[$a->type]; $l = $a->lead; $off = $l?->dnc_at && $T[2] && ! ($l->contract_ok && in_array($a->type, \App\Models\Activity::CONTRACT, true)); $edit = $can && $a->isOpen(); @endphp
<x-ui.head :title="$a->title" :icon="$T[1]" :sub="$T[0].($l ? ' · '.$l->company : '')">
    @if ($edit)<button type="button" class="btn btn-primary" data-ux-form="#doneForm"><i class="bi bi-check-lg" aria-hidden="true"></i>ทำเสร็จแล้ว</button>
        @if ($a->status === 'planned' && ! $off)<button type="button" class="btn btn-soft" data-ux-post="{{ route('tasks.start', $a) }}"><i class="bi bi-play-circle" aria-hidden="true"></i>เริ่มทำ</button>@endif
        <button type="button" class="btn btn-light" data-ux-form="#moveForm"><i class="bi bi-calendar-range" aria-hidden="true"></i>เลื่อน</button>
        <div class="dropdown"><button type="button" class="btn btn-light" data-bs-toggle="dropdown" aria-label="คำสั่งอื่น"><i class="bi bi-three-dots" aria-hidden="true"></i></button><div class="dropdown-menu dropdown-menu-end"><button type="button" class="dropdown-item" data-ux-form="#assignForm"><i class="bi bi-person-check me-2" aria-hidden="true"></i>มอบหมาย</button><button type="button" class="dropdown-item text-danger" data-ux-form="#cancelForm"><i class="bi bi-x-circle me-2" aria-hidden="true"></i>ยกเลิกงาน</button></div></div>@endif
</x-ui.head>
@if ($off && $a->isOpen())<div class="ux-note t-danger"><i class="bi bi-slash-circle" aria-hidden="true"></i><span class="grow"><b>ห้ามติดต่อรายนี้</b> งานที่ต้องคุยกับลูกค้าทำต่อไม่ได้</span></div>@endif
@if ($a->late())<div class="ux-note t-danger"><i class="bi bi-calendar-x" aria-hidden="true"></i><span class="grow"><b>เลยกำหนดแล้ว</b> ทำให้เสร็จ หรือเลื่อนพร้อมเหตุผล</span></div>@endif
<div class="ui-row c-8-4">
    <div class="min-w-0 d-grid gap-3 align-content-start">
        <x-ui.card title="รายละเอียด" icon="card-text">
            <ul class="ui-kv mb-0"><li><span>กำหนด</span><b>{{ $D::date($a->starts_at, $a->has_time ? 'time' : 'long') }}{{ $a->has_time ? ' น.' : ' ทั้งวัน' }}</b></li><li><span>สถานะ</span><b><x-ui.pill map="task" :status="$a->status" /></b></li>@if ($T[2])<li><span>ใครกำหนด</span><b>@if ($a->kind === 'agreed')<x-ui.pill tone="success">ลูกค้าตกลง</x-ui.pill>@else<x-ui.pill>แผนทีม</x-ui.pill>@endif</b></li>@endif<li><span>ผู้รับผิดชอบ</span><b>{{ $a->assignee?->name ?? 'ยังไม่มี' }}</b></li>@if ($a->contact)<li><span>ผู้ติดต่อ</span><b>{{ $a->contact->name }}</b></li>@endif</ul>
            @if ($a->note)<h3 class="dl-h">รายละเอียดเพิ่ม</h3><p class="dl-pre mb-0">{{ $a->note }}</p>@endif
        </x-ui.card>
        @if ($a->status === 'done')<x-ui.card title="ผลที่ได้" icon="check-circle"><p class="dl-pre mb-1">{{ $a->outcome }}</p><small class="text-muted">ทำจริง {{ $D::date($a->actual_at, $a->actual_at?->format('H:i') === '00:00' ? 'long' : 'time') }}</small></x-ui.card>@endif
        @if ($a->status === 'cancelled')<x-ui.card title="เหตุผลที่ยกเลิก" icon="x-circle"><p class="dl-pre mb-0">{{ $a->cancel_note }}</p></x-ui.card>@endif
    </div>
    <div class="min-w-0 d-grid gap-3 align-content-start">
        @if ($l)<x-ui.card title="เกี่ยวกับ" icon="building">
            @if ($see)<a class="dl-ch dl-src" href="{{ route('leads.show', $l) }}"><x-ui.av :name="$l->company" /><span class="min-w-0 flex-grow-1"><b>{{ $l->company }}</b><small>เปิดหน้าลีด</small></span><i class="bi bi-chevron-right" aria-hidden="true"></i></a>@else<div class="dl-ch"><x-ui.av :name="$l->company" /><span class="min-w-0"><b>{{ $l->company }}</b></span></div>@endif
            @if ($a->deal)<a class="dl-ch dl-src" href="{{ route('deals.show', $a->deal) }}"><span class="ti tint-primary"><i class="bi bi-briefcase" aria-hidden="true"></i></span><span class="min-w-0 flex-grow-1"><b>{{ $a->deal->name }}</b><small>เปิดหน้าดีล</small></span><i class="bi bi-chevron-right" aria-hidden="true"></i></a>@endif
            @if ($edit && $see && ! $off && $a->type === 'call')<a class="btn btn-soft mt-2" href="{{ route('calls.create', $l) }}"><i class="bi bi-telephone-plus" aria-hidden="true"></i>บันทึกการโทร</a>@endif
        </x-ui.card>@endif
        <x-ui.card title="ประวัติการเลื่อน" icon="clock-history">
            @forelse ($a->moves as $m)<div class="dl-ch"><span class="min-w-0"><b>{{ $D::date($m->from_at) }} เป็น {{ $D::date($m->to_at, $m->to_at->format('H:i') === '00:00' ? 'short' : 'time') }}</b><small>{{ $m->reason }}</small><small>{{ $m->user?->name ?? 'ระบบ' }} · {{ $D::date($m->created_at, 'time') }}</small></span></div>@empty<p class="text-muted mb-0">ยังไม่เคยเลื่อน</p>@endforelse
        </x-ui.card>
    </div>
</div>
@if ($edit)
<x-ui.modal id="doneForm" title="บันทึกผลจริง" :action="route('tasks.finish', $a)" ok="ทำเสร็จแล้ว"><x-ui.field name="actual_on" id="do_d" label="วันที่ทำจริง" type="date" req :value="today()->toDateString()" :max="today()->toDateString()" /><x-ui.field name="actual_time" id="do_t" label="เวลาจริง" req en max="5" :value="now()->format('H:i')" /><x-ui.field name="outcome" id="do_o" label="ผลที่ได้" type="textarea" rows="4" req max="3000" ph="เช่น ฝ่ายไอทีตรวจแล้วผ่าน ขอใบราคาฉบับแก้" /></x-ui.modal>
<x-ui.modal id="moveForm" title="เลื่อนงาน" :action="route('tasks.move', $a)" ok="เลื่อน" icon="calendar-range"><x-ui.field name="on" id="mv_d" label="วันใหม่" type="date" req :min="today()->toDateString()" :value="$a->starts_at->max(today())->toDateString()" /><x-ui.field name="time" id="mv_t" label="เวลา" en max="5" ph="ว่าง = ทั้งวัน" :value="$a->has_time ? $a->starts_at->format('H:i') : ''" /><x-ui.field name="reason" id="mv_r" label="เหตุผลที่เลื่อน" req max="300" wide ph="เช่น ลูกค้าขอเลื่อนเป็นสัปดาห์หน้า" /></x-ui.modal>
<x-ui.modal id="assignForm" title="มอบหมายงาน" :action="route('tasks.assign', $a)" ok="มอบหมาย"><x-ui.field name="assignee_id" id="as_i" label="ผู้รับผิดชอบ" type="select" :opts="$people" :value="$a->assignee_id" ph="เลือก" req="เลือกผู้รับผิดชอบ" wide hint="คนที่ได้รับเห็นแจ้งเตือนทันที" /></x-ui.modal>
<x-ui.modal id="cancelForm" title="ยกเลิกงาน" :action="route('tasks.cancel', $a)" ok="ยกเลิกงาน" no="กลับ" icon="x-circle"><x-ui.field name="note" id="cn_n" label="เหตุผล" req max="300" wide /></x-ui.modal>
@endif
@endsection
