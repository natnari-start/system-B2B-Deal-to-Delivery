@extends('layouts.admin')

@section('title', 'แก้ไขแผน')
@section('page-title', 'แก้ไขแผน')
@section('no-page-head', '1')

@section('content')
@php
    $D = \App\Support\Ui\Ui::class; $t = today()->toDateString(); $T = array_map(fn ($x) => $x[0], \App\Models\Activity::TYPES); $B = \App\Models\Deal::BLOCKERS;
    $sug = $ai?->answer()['plan'] ?? null; $xd = $sug ? today()->addDays($sug['days']) : null; $xd = $xd?->isWeekend() ? $xd->next('Monday') : $xd;
    $rev = $p?->review_at && $p->review_at->gte(today()) ? $p->review_at : null;
    $cmp = $theirs ? [
        'blocker' => ['จุดติด', $B[$theirs->blocker] ?? 'ไม่มี', (string) $theirs->blocker], 'approach' => ['วิธีที่จะใช้', $theirs->approach ?: '-', (string) $theirs->approach], 'next_step' => ['งานถัดไป', $theirs->next_step, $theirs->next_step], 'next_type' => ['ชนิดงาน', $T[$theirs->next_type] ?? '-', $theirs->next_type],
        'assignee_id' => ['ผู้รับผิดชอบ', $theirs->assignee?->name ?? '-', (string) $theirs->assignee_id], 'review_on' => ['วันทบทวน', $D::date($theirs->review_at, 'long'), $theirs->review_at?->toDateString()], 'review_time' => ['เวลา', $theirs->review_at?->format('H:i') === '00:00' ? 'ทั้งวัน' : $theirs->review_at?->format('H:i'), $theirs->review_at?->format('H:i') === '00:00' ? '' : $theirs->review_at?->format('H:i')], 'note' => ['โน้ต', $theirs->note ?: '-', (string) $theirs->note],
    ] : [];
@endphp
<x-ui.head title="แก้ไขแผน" icon="signpost-split" :sub="$d->name.' · '.($base ? 'ต่อจากฉบับที่ '.$base : 'ฉบับแรก')"><a class="btn btn-light" href="{{ route('deals.show', $d) }}">ยกเลิก</a></x-ui.head>
@if ($theirs)<div class="ux-note t-danger"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i><span class="grow"><b>ยังไม่ได้บันทึก มีแผนฉบับที่ {{ $theirs->no }} เข้ามาก่อน</b> {{ $theirs->author?->name ?? 'ระบบ' }} บันทึกเมื่อ {{ $D::date($theirs->created_at, 'time') }} เทียบทีละช่องกับการ์ดฉบับที่ {{ $theirs->no }} แล้วกดบันทึกอีกครั้ง</span></div>@endif
@if ($ai)<div class="ux-note t-info"><i class="bi bi-stars" aria-hidden="true"></i><span class="grow"><b>ใส่แผนที่ AI เสนอแล้ว</b> ยังไม่ได้บันทึก ตรวจและปรับให้ตรงกับลูกค้ารายนี้ก่อน</span></div>@endif
<form method="POST" action="{{ route('deals.plan.save', $d) }}" class="ux-form {{ $theirs ? '' : 'is-plain' }}" id="planForm" novalidate>
    @csrf<input type="hidden" name="base" value="{{ $base }}"><input type="hidden" name="ai_run_id" value="{{ old('ai_run_id', $ai?->id) }}"><input type="hidden" name="playbook_no" value="{{ $book->no }}">
    <div class="ui-card min-w-0"><div class="ux-fields">
        <x-ui.field name="blocker" label="จุดติดตอนนี้" type="select" :opts="$B" :value="$sug ? $sug['blocker'] : $p?->blocker" ph="ไม่มี" wide />
        <div class="dl-tip wide" id="tip" data-guides="{{ $D::json(app(\App\Services\Playbook\Playbook::class)->guides($book)) }}" hidden>@foreach ($book->blockers as $b)<div data-tip="{{ $b->item }}" hidden><b>แนวทางจากคู่มือฉบับที่ {{ $book->no }}</b><p>{{ $b->approach }}</p>@if ($b->questionList())<ul class="dl-qs">@foreach ($b->questionList() as $x)<li><i class="bi bi-question-circle" aria-hidden="true"></i>{{ $x }}</li>@endforeach</ul>@endif</div>@endforeach<div class="dl-acts"><button type="button" class="btn btn-soft" data-tip-use><i class="bi bi-journal-check" aria-hidden="true"></i>ใช้แนวทางจากคู่มือ</button></div></div>
        <x-ui.field name="approach" label="วิธีที่จะใช้" type="textarea" rows="3" :value="$sug['approach'] ?? $p?->approach" max="3000" ph="เช่น พาฝ่ายไอทีดูระบบจริง 30 นาที" />
        <x-ui.field name="next_step" label="งานถัดไป" req max="300" wide :value="$sug['next_step'] ?? ($rev ? $p->next_step : '')" ph="เช่น ขอรายการข้อกำหนดจากคุณชาญ" />
        <x-ui.field name="next_type" label="ชนิดงาน" type="select" :opts="$T" :value="$sug['next_type'] ?? $p?->next_type ?? 'call'" req />
        <x-ui.field name="assignee_id" label="ผู้รับผิดชอบ" type="select" :opts="$people" :value="$p?->assignee_id ?? $d->lead->owner_id ?? auth()->id()" req />
        <x-ui.field name="review_on" label="วันทบทวน" type="date" req :min="$t" :value="$xd?->toDateString() ?? $rev?->toDateString()" />
        <x-ui.field name="review_time" label="เวลา" en max="5" ph="ว่าง = ทั้งวัน" :value="$rev && $rev->format('H:i') !== '00:00' ? $rev->format('H:i') : ''" />
        <x-ui.field name="note" label="โน้ต" type="textarea" rows="3" :value="$p?->note" max="3000" />
        <div class="ux-note wide"><i class="bi bi-calendar-check" aria-hidden="true"></i><span class="grow">บันทึกแล้วงานถัดไปขึ้นปฏิทินของผู้รับผิดชอบเอง แผนเก่ายังเปิดดูได้</span></div>
    </div><div class="ux-hide-m mt-3"><button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-check-lg" aria-hidden="true"></i>บันทึกเป็นฉบับที่ {{ $base + 1 }}</button></div></div>
    @if ($theirs)<aside class="ux-sum min-w-0"><div class="ui-card"><div class="ui-card-head"><h2><i class="bi bi-people" aria-hidden="true"></i>ฉบับที่ {{ $theirs->no }}</h2></div>
        @foreach ($cmp as $k => [$label, $text, $v])@php $same = (string) old($k) === (string) $v; @endphp<div class="dl-ch"><span class="min-w-0 flex-grow-1"><small>{{ $label }}</small><b class="dl-pre">{{ $text }}</b></span>@if ($same)<x-ui.pill tone="muted">ตรงกัน</x-ui.pill>@else<button type="button" class="btn btn-sm btn-soft" data-take="{{ $D::json([$k => $v]) }}" aria-label="ใช้ค่า{{ $label }}ของฉบับที่ {{ $theirs->no }}">ใช้ค่านี้</button>@endif</div>@endforeach
    </div></aside>@endif
    <div class="ux-dock"><div><small>{{ $d->name }}</small></div><button type="submit" class="btn btn-primary">บันทึก</button></div>
</form>
@endsection
@push('scripts')<script src="{{ asset('js/dealone.js') }}?v={{ @filemtime(public_path('js/dealone.js')) }}"></script>@endpush
