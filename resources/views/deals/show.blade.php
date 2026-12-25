@extends('layouts.admin')

@section('title', $d->name)
@section('page-title', $d->name)
@section('no-page-head', '1')

@section('content')
@php
    $D = \App\Support\Ui\Ui::class; $M = \App\Support\Money::class; $Dl = \App\Models\Deal::class; $go = $can && $d->status === 'open'; $off = (bool) $l->dnc_at; $t = today()->toDateString();
    $VI = ['call' => 'telephone', 'email' => 'envelope', 'meet' => 'people', 'chat' => 'chat']; [$pn, $pt] = $Dl::PAID[$d->payState()]; $got = (int) $d->payments->sum('paid'); $all = (int) $d->payments->sum('amount'); $E = \App\Models\DealStageLog::EVENTS;
@endphp
<x-ui.head :title="$d->name" icon="briefcase" :sub="$l->company.' · มูลค่า '.$M::show($d->value).' · '.$d->products->map(fn ($p) => $p->vendor->name)->unique()->implode(', ')">
    @if ($d->plan_no && $see)<a class="btn btn-light" href="{{ route('deals.plans', $d) }}"><i class="bi bi-clock-history" aria-hidden="true"></i>แผนฉบับที่ {{ $d->plan_no }}</a>@endif
    @if ($go && $d->stage < 7)<a class="btn btn-soft" href="{{ route('deals.stage', $d) }}"><i class="bi bi-arrow-right-circle" aria-hidden="true"></i>ย้ายขั้น</a>@endif
    @if ($go)<a class="btn btn-primary" href="{{ route('deals.plan', $d) }}"><i class="bi bi-pencil" aria-hidden="true"></i>แก้ไขแผน</a>@endif
    @if ($can)<div class="dropdown"><button type="button" class="btn btn-light" data-bs-toggle="dropdown" aria-label="คำสั่งอื่น"><i class="bi bi-three-dots" aria-hidden="true"></i></button><div class="dropdown-menu dropdown-menu-end">
        <a class="dropdown-item" href="{{ route('deals.edit', $d) }}"><i class="bi bi-pencil me-2" aria-hidden="true"></i>แก้ชื่อ มูลค่า สินค้า</a>
        @if ($d->running())<button type="button" class="dropdown-item" data-ux-form="#pauseForm"><i class="bi bi-pause-circle me-2" aria-hidden="true"></i>พักไว้</button>@endif
        @if ($d->status !== 'lost' && $d->stage < 6)<button type="button" class="dropdown-item text-danger" data-ux-form="#loseForm"><i class="bi bi-x-circle me-2" aria-hidden="true"></i>ไม่ได้งาน</button>@endif
        @if ($d->stage === 1 && ! $d->plan_no && $d->status === 'open' && $d->payments->isEmpty())<button type="button" class="dropdown-item text-danger" data-ux-post="{{ route('deals.destroy', $d) }}" data-method="DELETE"><i class="bi bi-trash3 me-2" aria-hidden="true"></i>ลบดีล</button>@endif
    </div></div>@endif
</x-ui.head>
@if ($d->status !== 'open')<div class="ux-note {{ $d->status === 'paused' ? 't-warning' : 't-danger' }}"><i class="bi bi-{{ $d->status === 'paused' ? 'pause-circle' : 'x-circle' }}" aria-hidden="true"></i><span class="grow"><b>{{ $d->status === 'paused' ? 'พักไว้ถึง '.$D::date($d->paused_until, 'long') : 'ไม่ได้งาน: '.$Dl::LOST[$d->lost_reason] }}</b> {{ $d->status_note }}</span>@if ($can)<button type="button" class="btn btn-sm btn-light" data-ux-form="#resumeForm">{{ $d->status === 'paused' ? 'ทำต่อ' : 'เปิดใหม่' }}</button>@endif</div>@endif
@if ($off)<div class="ux-note t-danger"><i class="bi bi-slash-circle" aria-hidden="true"></i><span class="grow"><b>ห้ามติดต่อรายนี้</b> {{ $l->contract_ok ? 'ผู้จัดการเปิดให้นัดเรื่องชำระเงินและส่งมอบได้' : 'ทำได้เฉพาะงานภายใน' }}</span>
    @if ($d->status === 'open' && $d->stage >= 6 && Gate::allows(\App\Support\Permissions::MANAGE))@if ($l->contract_ok)<button type="button" class="btn btn-sm btn-light" data-ux-post="{{ route('dnc.contract', $l) }}" data-body="{{ $D::json(['on' => 0]) }}">ปิดการคุยตามสัญญา</button>@else<button type="button" class="btn btn-sm btn-light" data-ux-form="#contractForm">ให้คุยเรื่องตามสัญญา</button>@endif @endif</div>@endif
@if ($go && ! $d->plan_no)<div class="ux-note t-info"><i class="bi bi-signpost-split" aria-hidden="true"></i><span class="grow"><b>ยังไม่มีแผน</b> กำหนดงานถัดไป ผู้รับผิดชอบ และวันทบทวน ระบบจะเตือนให้</span></div>@endif
@include('deals.steps')
<div class="ui-row c-8-4">
    <div class="min-w-0 d-grid gap-3 align-content-start">
        <x-ui.card title="ความพร้อมก่อนปิดการขาย" icon="clipboard-check" id="ready">
            <x-slot:more><span class="dl-rd"><span class="dl-ready {{ $d->ready === 9 ? 'is-ok' : '' }}"><i style="width:{{ round($d->ready / 9 * 100) }}%"></i></span>ยืนยันแล้ว {{ $d->ready }} จาก 9</span></x-slot:more>
            <ul class="dl-nine">@foreach ($Dl::CHECKS as $k => [$name, $ask])
                @php $c = $checks->get($k); $st = $c?->state ?? 'none'; $bad = $st === 'ok' && ! $c->counts(); [$sn, $stn, $si] = $Dl::STATES[$st]; $f = $c?->fact; @endphp
                <li><b>{{ $name }}</b><span>@if ($bad)<x-ui.pill tone="warning" icon="exclamation-triangle">หลักฐานเลิกใช้แล้ว</x-ui.pill>@else<x-ui.pill :tone="$stn" :icon="$si">{{ $sn }}</x-ui.pill>@endif</span>
                    <span class="min-w-0">{{ $c?->text ?? ($st === 'none' ? 'ลองถาม: '.$ask : '-') }}@if ($f && ! $bad)<small><i class="bi bi-{{ $VI[$f->said_via] ?? 'patch-check' }}" aria-hidden="true"></i> {{ $f->said_by }} {{ $D::date($f->happened_on) }}</small>@elseif ($st === 'guess')<small>ยังไม่มีหลักฐาน</small>@endif</span>
                    @if ($can)<button type="button" class="btn btn-light btn-icon" aria-label="แก้{{ $name }}" data-ux-form="#checkForm" data-title="{{ $name }}" data-action="{{ route('deals.check', [$d, $k]) }}" data-values="{{ $D::json(['state' => $st, 'text' => (string) $c?->text, 'fact_id' => $bad || ! $c?->fact_id ? 'new' : (string) $c->fact_id]) }}"><i class="bi bi-pencil" aria-hidden="true"></i></button>@endif</li>@endforeach</ul>
        </x-ui.card>
        <x-ui.card title="แผนที่บันทึกล่าสุด" icon="signpost-split">
            @if ($plan)<x-slot:more><x-ui.pill>บันทึกโดย {{ $plan->author?->name ?? 'ระบบ' }} {{ $D::date($plan->created_at) }}</x-ui.pill></x-slot:more> @endif
            @if ($plan)@include('deals.plan-kv', ['p' => $plan])@else<x-ui.empty icon="signpost-split" title="ยังไม่มีแผน" text="แผนบอกว่าติดเรื่องอะไร ใครทำอะไรต่อ และทบทวนวันไหน">@if ($go)<a class="btn btn-soft" href="{{ route('deals.plan', $d) }}">เริ่มวางแผน</a>@endif</x-ui.empty>@endif
        </x-ui.card>
        @if ($see)<x-ui.card title="งวดชำระ" icon="cash-coin" id="pay">
            <x-slot:more><span class="d-flex gap-2 align-items-center">@if ($all)<x-ui.pill :tone="$pt">{{ $pn }}</x-ui.pill>@endif @if ($can && $d->status !== 'lost')<button type="button" class="btn btn-sm btn-soft" data-ux-form="#payForm" data-title="เพิ่มงวด" data-values="{{ $D::json(['label' => 'งวดที่ '.($d->payments->count() + 1), 'amount' => $all === 0 ? (string) $M::input($d->value) : (string) $M::input(max(0, (int) $d->value - $all) ?: null), 'due_on' => '']) }}"><i class="bi bi-plus-lg" aria-hidden="true"></i>เพิ่มงวด</button>@endif</span></x-slot:more>
            @if ($all)<x-ui.facts :items="['ยอดทุกงวด' => $M::show($all), 'รับแล้ว' => $M::show($got), 'ค้างรับ' => $M::show($all - $got)]" class="mb-2" />@if ($d->value !== null && $all !== $d->value)<div class="ux-note t-warning"><i class="bi bi-info-circle" aria-hidden="true"></i><span class="grow">ยอดทุกงวดไม่เท่ากับมูลค่าดีล {{ $M::show($d->value) }}</span></div>@endif @endif
            @forelse ($d->payments as $p)
                @php [$sn, $sc] = $Dl::PAID[$p->state()]; $left = $p->amount - $p->paid; $late = $left && $p->due_on?->lt(today()); @endphp
                <div class="dl-pay"><div class="dl-ch"><span class="min-w-0 flex-grow-1"><b>{{ $p->label }} {{ $M::show($p->amount) }}</b><small class="{{ $late ? 'text-danger' : '' }}">{{ $p->due_on ? 'ครบกำหนด '.$D::date($p->due_on) : 'ยังไม่กำหนดวัน' }}{{ $late ? ' เลยกำหนดแล้ว' : '' }}{{ $p->paid && $left ? ' · ค้าง '.$M::show($left) : '' }}</small></span><x-ui.pill :tone="$sc">{{ $sn }}</x-ui.pill>
                    @if ($can)@if ($left)<button type="button" class="btn btn-sm btn-soft" data-ux-form="#getForm" data-title="รับเงิน {{ $p->label }}" data-action="{{ route('deals.payments.receive', [$d, $p]) }}" data-values="{{ $D::json(['request_id' => (string) \Illuminate\Support\Str::uuid(), 'amount' => $M::input($left), 'paid_on' => $t, 'ref' => '']) }}">รับเงิน</button>@endif
                    <div class="dropdown"><button type="button" class="btn btn-light btn-icon" data-bs-toggle="dropdown" aria-label="จัดการ {{ $p->label }}"><i class="bi bi-three-dots" aria-hidden="true"></i></button><div class="dropdown-menu dropdown-menu-end"><button type="button" class="dropdown-item" data-ux-form="#payForm" data-title="แก้ {{ $p->label }}" data-action="{{ route('deals.payments.update', [$d, $p]) }}" data-method="PUT" data-values="{{ $D::json(['label' => $p->label, 'amount' => $M::input($p->amount), 'due_on' => $p->due_on?->toDateString() ?? '']) }}"><i class="bi bi-pencil me-2" aria-hidden="true"></i>แก้งวด</button>@if ($p->receipts->isEmpty())<button type="button" class="dropdown-item text-danger" data-ux-post="{{ route('deals.payments.destroy', [$d, $p]) }}" data-method="DELETE" data-ask="ลบ {{ $p->label }} ใช่ไหม"><i class="bi bi-trash3 me-2" aria-hidden="true"></i>ลบงวด</button>@endif</div></div>@endif</div>
                    @foreach ($p->receipts as $r)<div class="dl-rc {{ $r->voided_at ? 'is-old' : '' }}"><span class="min-w-0"><b>{{ $M::show($r->amount) }}</b> {{ $D::date($r->paid_on) }} {{ \App\Models\DealReceipt::METHODS[$r->method] ?? '' }} {{ $r->ref }}<small>{{ $r->author?->name ?? 'ระบบ' }}{{ $r->voided_at ? ' · ยกเลิก: '.$r->void_note : '' }}</small></span>@if ($can && ! $r->voided_at)<button type="button" class="btn btn-sm btn-light" data-ux-form="#voidForm" data-action="{{ route('deals.receipts.void', [$d, $r]) }}">ยกเลิกรายการ</button>@endif</div>@endforeach</div>
            @empty<p class="text-muted mb-0">ยังไม่ได้ตั้งงวด ตั้งได้ทุกขั้น ระบบเตือนก่อนครบกำหนด 3 วัน</p>@endforelse
        </x-ui.card>@endif
    </div>
    <div class="min-w-0 d-grid gap-3 align-content-start">
        <x-ui.card title="งานในปฏิทิน" icon="calendar3">
            @if ($can && $d->status === 'open')<x-slot:more><a class="btn btn-sm btn-soft" href="{{ route('tasks.create', ['deal' => $d->id]) }}"><i class="bi bi-plus-lg" aria-hidden="true"></i>เพิ่มงาน</a></x-slot:more> @endif
            @forelse ($tasks as $a)@include('tasks.row', ['day' => true])@empty<p class="text-muted mb-0">ยังไม่มีงาน</p>@endforelse
        </x-ui.card>
        @if ($see && $d->running() && ! $off && ($run || ($go && \App\Services\Ai\OpenRouter::on())))
        <x-ui.card title="คำแนะนำ AI" icon="stars" id="ai">
            @if ($go && \App\Services\Ai\OpenRouter::on())@component('ai.box', ['job' => 'deal', 'id' => $d->id, 'label' => $run ? 'วิเคราะห์จากหลักฐานล่าสุด' : 'วิเคราะห์ดีลด้วย AI'])@if ($run)@include('ai.deal', ['r' => $run, 'a' => $run->answer(), 'can' => $go])@endif @endcomponent
            @elseif ($run)@include('ai.deal', ['r' => $run, 'a' => $run->answer(), 'can' => false])@endif
        </x-ui.card>@endif
        @if ($d->running())@php $sk = \App\Models\PlaybookVersion::STAGE[$d->stage]; $bk = $d->blocker ? $book->blockers->firstWhere('item', $d->blocker) : null; @endphp
        <x-ui.card title="คู่มือขายช่วงนี้" icon="journal-bookmark">
            @if ($bk)<b>{{ $Dl::BLOCKERS[$d->blocker] }}</b><p class="mt-1 mb-2">{{ $bk->approach }}</p>@if ($bk->questionList())<ul class="dl-qs mb-2">@foreach ($bk->questionList() as $x)<li><i class="bi bi-question-circle" aria-hidden="true"></i>{{ $x }}</li>@endforeach</ul>@endif @endif
            <a class="dl-ch dl-src" href="{{ route('playbook.section', $sk) }}"><span class="ti tint-primary"><i class="bi bi-{{ \App\Models\PlaybookVersion::SECTIONS[$sk][1] }}" aria-hidden="true"></i></span><span class="min-w-0 flex-grow-1"><b>{{ \App\Models\PlaybookVersion::SECTIONS[$sk][0] }}</b><small>อ่านทั้งหมวด</small></span><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
        </x-ui.card>@endif
        <x-ui.card title="ลูกค้า" icon="building">
            @if ($see)<a class="dl-ch dl-src" href="{{ route('leads.show', $l) }}"><x-ui.av :name="$l->company" /><span class="min-w-0 flex-grow-1"><b>{{ $l->company }}</b><small>ผู้ดูแล {{ $l->owner?->name ?? 'ยังไม่มี' }}</small></span><i class="bi bi-chevron-right" aria-hidden="true"></i></a>@else<div class="dl-ch"><x-ui.av :name="$l->company" /><span class="min-w-0"><b>{{ $l->company }}</b><small>ผู้ดูแล {{ $l->owner?->name ?? 'ยังไม่มี' }}</small></span></div>@endif
            <h3 class="dl-h">สินค้า</h3><ul class="dl-qs">@foreach ($d->products as $p)<li><i class="bi bi-box-seam" aria-hidden="true"></i><span>{{ $p->name }}<small>{{ $p->vendor->name }}</small></span></li>@endforeach</ul>
            @if ($d->close_ref)<ul class="ui-kv mt-3 mb-0"><li><span>เลขอ้างอิง</span><b>{{ $d->close_ref }}</b></li><li><span>ปิดการขาย</span><b>{{ $D::date($d->closed_on) }}</b></li>@if ($d->delivered_on)<li><span>ส่งมอบ</span><b>{{ $D::date($d->delivered_on) }}</b></li><li><span>ผู้รับมอบ</span><b>{{ $d->received_by }}</b></li>@endif</ul>@endif
        </x-ui.card>
        <x-ui.card title="ประวัติขั้น" icon="clock-history">
            @foreach ($d->logs as $x)<div class="dl-ch dl-touch"><span class="ti tint-primary"><i class="bi bi-{{ $E[$x->event][1] }}" aria-hidden="true"></i></span><span class="min-w-0"><b>{{ $E[$x->event][0] }}{{ in_array($x->event, ['move', 'back'], true) ? 'ไป'.$Dl::STAGES[$x->to_stage][0] : '' }}</b>@if ($x->proof)<span class="dl-pre d-block">{{ $x->proof }}</span>@endif<small>{{ $x->user?->name ?? 'ระบบ' }} · {{ $D::date($x->created_at, 'time') }}</small></span></div>@endforeach
        </x-ui.card>
    </div>
</div>
@if ($can)
<x-ui.modal id="checkForm" title="ความพร้อม" action="#" method="PUT">
    <x-ui.field name="state" id="ck_s" label="สถานะ" type="opts" :opts="array_map(fn ($s) => $s[0], $Dl::STATES)" />
    <x-ui.field name="fact_id" id="ck_f" label="หลักฐานที่ลูกค้าพูด" type="select" :opts="['new' => '+ เพิ่มหลักฐานใหม่'] + $facts->mapWithKeys(fn ($f) => [$f->id => \Illuminate\Support\Str::limit($f->text, 90).' ('.$f->said_by.')'])->all()" value="new" wide data-when="state=ok" />
    <x-ui.field name="text" id="ck_t" label="สิ่งที่รู้" type="textarea" rows="3" max="500" data-when="state=guess|waiting|ok" hint="เลือกหลักฐานเดิมแล้วเว้นว่างได้ ระบบใช้ข้อความจากหลักฐาน" />
    <x-ui.field name="said_by" id="ck_b" label="ใครพูด" max="160" :value="$names[0] ?? ''" req data-when="state=ok&fact_id=new" />
    <x-ui.field name="said_via" id="ck_v" label="ช่องทาง" type="select" :opts="\App\Models\Fact::VIA" value="call" data-when="state=ok&fact_id=new" />
    <x-ui.field name="happened_on" id="ck_d" label="วันที่พูด" type="date" :value="$t" :max="$t" req data-when="state=ok&fact_id=new" />
</x-ui.modal>
<x-ui.modal id="payForm" title="เพิ่มงวด" :action="route('deals.payments.store', $d)"><x-ui.field name="label" id="py_l" label="ชื่องวด" req max="120" /><x-ui.field name="amount" id="py_a" label="จำนวนเงิน" type="money" req /><x-ui.field name="due_on" id="py_d" label="วันครบกำหนด" type="date" /></x-ui.modal>
<x-ui.modal id="getForm" title="รับเงิน" action="#" ok="บันทึกรับเงิน"><span hidden><input type="hidden" name="request_id" value=""></span><x-ui.field name="amount" id="gt_a" label="จำนวนเงิน" type="money" req hint="รับบางส่วนได้" /><x-ui.field name="paid_on" id="gt_d" label="วันที่รับเงิน" type="date" req :max="$t" /><x-ui.field name="pay_by" id="gt_m" label="วิธีชำระ" type="select" :opts="\App\Models\DealReceipt::METHODS" value="transfer" /><x-ui.field name="ref" id="gt_r" label="เลขอ้างอิง" max="120" /></x-ui.modal>
<x-ui.modal id="voidForm" title="ยกเลิกรายการรับเงิน" action="#" ok="ยกเลิกรายการ" no="กลับ"><x-ui.field name="note" id="vo_n" label="เหตุผล" req max="300" wide /></x-ui.modal>
<x-ui.modal id="pauseForm" title="พักดีลไว้" :action="route('deals.pause', $d)" ok="พักไว้"><x-ui.field name="paused_until" id="pz_d" label="กลับมาดูวันที่" type="date" req :min="today()->addDay()->toDateString()" /><x-ui.field name="note" id="pz_n" label="เหตุผล" max="500" wide /></x-ui.modal>
<x-ui.modal id="loseForm" title="ไม่ได้งาน" :action="route('deals.lose', $d)"><x-ui.field name="lost_reason" id="ls_r" label="สาเหตุ" type="select" :opts="$Dl::LOST" ph="เลือก" req="เลือกสาเหตุ" wide /><x-ui.field name="note" id="ls_n" label="รายละเอียด" type="textarea" rows="3" max="500" /><div class="ux-note t-warning wide"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i><span class="grow">งานค้างของดีลนี้ถูกยกเลิก เปิดดีลใหม่ภายหลังได้</span></div></x-ui.modal>
<x-ui.modal id="resumeForm" title="กลับมาทำต่อ" :action="route('deals.resume', $d)" ok="ทำต่อ"><x-ui.field name="note" id="rs_n" label="เหตุผล" max="500" wide :req="$d->status === 'lost'" /></x-ui.modal>
@endif
@can(\App\Support\Permissions::MANAGE)<x-ui.modal id="contractForm" title="ให้คุยเรื่องตามสัญญา" :action="route('dnc.contract', $l)" ok="เปิดให้คุย"><span hidden><input type="hidden" name="on" value="1"></span><x-ui.field name="note" id="co_n" label="เรื่องที่ต้องคุย" req max="300" wide ph="เช่น นัดติดตั้งและเก็บเงินงวดสุดท้าย" /><div class="ux-note wide"><i class="bi bi-info-circle" aria-hidden="true"></i><span class="grow">นัดได้เฉพาะชำระเงินและส่งมอบ การโทรขายและอีเมลยังถูกห้ามเหมือนเดิม</span></div></x-ui.modal>@endcan
@endsection
@push('scripts')<script src="{{ asset('js/dealone.js') }}?v={{ @filemtime(public_path('js/dealone.js')) }}"></script>@endpush
