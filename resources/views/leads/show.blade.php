@extends('layouts.admin')

@section('title', $l->company)
@section('page-title', $l->company)
@section('no-page-head', '1')

@section('content')
@php
    $ui = \App\Support\Ui\Ui::class; $manage = Gate::allows(\App\Support\Permissions::MANAGE); $S = \App\Support\Ui\Status::opts('lead');
    $site = $l->website ? (preg_match('#^https?://#i', $l->website) ? $l->website : 'https://'.$l->website) : null;
    $R = \App\Models\Contact::ROLES;
    $live = $l->facts->filter->isLive(); $gone = $l->facts->reject->isLive(); $ok = $l->sources->where('status', 'ok')->pluck('title', 'id')->all();
    $off = (bool) $l->dnc_at; $now = $dncs->first(fn ($e) => $e->scope === 'lead' && ! $e->lifted_at);
@endphp
<x-ui.head :title="$l->company" icon="building" :sub="($l->isPerson() ? 'บุคคล' : ($l->industry?->name ?? 'ยังไม่ระบุอุตสาหกรรม')).' · '.($l->owner ? 'ผู้ดูแล '.$l->owner->name : 'ไม่มีผู้ดูแล')">
    @if ($can && ! $off)<a class="btn btn-primary" href="{{ route('calls.create', $l) }}"><i class="bi bi-telephone-plus" aria-hidden="true"></i>บันทึกการโทร</a><button type="button" class="btn btn-soft" data-ux-post="{{ route('emails.store', $l) }}"><i class="bi bi-envelope" aria-hidden="true"></i>เขียนอีเมล</button><a class="btn btn-light" href="{{ route('leads.edit', $l) }}"><i class="bi bi-pencil" aria-hidden="true"></i>แก้ไข</a>@endif
    @if (! $off || $manage)
        <div class="dropdown"><button type="button" class="btn btn-light" data-bs-toggle="dropdown" aria-label="คำสั่งอื่น"><i class="bi bi-three-dots" aria-hidden="true"></i></button>
            <div class="dropdown-menu dropdown-menu-end">
                @if ($manage)<button type="button" class="dropdown-item" data-ux-form="#ownerForm"><i class="bi bi-person-check me-2" aria-hidden="true"></i>เปลี่ยนผู้ดูแล</button><a class="dropdown-item" href="{{ route('leads.merge', $l) }}"><i class="bi bi-intersect me-2" aria-hidden="true"></i>รวมกับลีดอื่น</a>@endif
                @unless ($off)<button type="button" class="dropdown-item text-danger" data-ux-form="#dncForm" data-title="ห้ามติดต่อ {{ $l->company }}" data-action="{{ route('dnc.lead', $l) }}"><i class="bi bi-slash-circle me-2" aria-hidden="true"></i>ห้ามติดต่อ</button>@endunless
                @if ($manage)<button type="button" class="dropdown-item text-danger" data-ux-post="{{ route('leads.destroy', $l) }}" data-method="DELETE"><i class="bi bi-trash3 me-2" aria-hidden="true"></i>ลบลีด</button>@endif
            </div></div>
    @endif
</x-ui.head>
@if ($off)<div class="ux-note t-danger"><i class="bi bi-slash-circle" aria-hidden="true"></i><span class="grow"><b>ห้ามติดต่อรายนี้</b> {{ $now ? \App\Models\DncEvent::REASONS[$now->reason].' ตั้งโดย '.$now->created_name.' '.$ui::date($now->created_at, 'time') : '' }} ห้ามโทร ส่งอีเมล หรือนัดทุกช่องทาง ยังเก็บหลักฐานภายในได้</span>@if ($now && $manage)<button type="button" class="btn btn-sm btn-light" data-ux-form="#liftForm" data-action="{{ route('dnc.lift', $now) }}">ยกเลิกห้ามติดต่อ</button>@endif</div>@endif
@unless ($can)<div class="ux-note"><i class="bi bi-eye" aria-hidden="true"></i><span class="grow">ดูได้อย่างเดียว แก้ได้เฉพาะลีดที่ตัวเองดูแล แต่ตั้งห้ามติดต่อได้ทุกราย</span></div>@endunless
@if ($id = session('draft'))<div class="ux-note"><i class="bi bi-envelope-check" aria-hidden="true"></i><span class="grow"><b>บันทึกการโทรแล้ว</b> เขียนอีเมลสรุปจากสายนี้ต่อได้เลย</span><button type="button" class="btn btn-sm btn-primary" data-ux-post="{{ route('emails.store', $l) }}" data-body="{{ $ui::json(['call_id' => $id]) }}">ร่างอีเมลจากการโทรนี้</button></div>@endif
@if ($l->follow_on && ! $off && ! in_array($l->status, ['paused', 'closed'], true))@php $fd = (int) today()->diffInDays($l->follow_on, false); @endphp<div class="ux-note {{ $fd < 0 ? 't-danger' : ($fd === 0 ? 't-warning' : '') }}"><i class="bi bi-calendar-check" aria-hidden="true"></i><span class="grow"><b>ติดตาม {{ $ui::date($l->follow_on, 'long') }}{{ $fd < 0 ? ' เลยมา '.-$fd.' วัน' : ($fd === 0 ? ' วันนี้' : '') }}</b> {{ $l->next_step }} ({{ \App\Models\Call::followKinds()[$l->follow_kind] ?? '-' }})</span></div>@endif
<div class="ui-row c-8-4">
    <div class="min-w-0 d-grid gap-3 align-content-start">
        @if ($l->isPerson())
            <x-ui.card title="ข้อมูลติดต่อบุคคล" icon="person">
                <dl class="mb-0">
                    <dt>ชื่อบุคคล</dt><dd>{{ $l->company }}</dd>
                    <dt>เบอร์โทรศัพท์</dt><dd>{{ $l->phone ?: '—' }}</dd>
                    @foreach (['facebook_post_url' => 'ลิงก์โพสต์ Facebook', 'facebook_profile_url' => 'ลิงก์โปรไฟล์ Facebook'] as $field => $label)
                        <dt>{{ $label }}</dt>
                        <dd class="text-break">
                            @if ($l->$field && ! $off)
                                <a href="{{ $l->$field }}" target="_blank" rel="noopener noreferrer">{{ $l->$field }}</a>
                            @else
                                {{ $l->$field ?: '—' }}
                            @endif
                        </dd>
                    @endforeach
                    <dt>LINE</dt><dd class="text-break">{{ $l->line_contact ?: '—' }}</dd>
                </dl>
            </x-ui.card>
        @endif
        <x-ui.card title="ก่อนโทร" icon="chat-quote">
            @if ($can && ! $off)<x-slot:more><a class="btn btn-sm btn-soft" href="{{ route('leads.edit', $l) }}#sec3">แก้บท</a></x-slot:more> @endif
            @if ($l->opener || $l->questionList())
                @if ($l->opener)<div class="ux-note t-info dl-open"><i class="bi bi-chat-quote" aria-hidden="true"></i><span class="grow"><b>ประโยคเปิดสาย</b>{{ $l->opener }}</span></div>@endif
                @if ($q = $l->questionList())<h3 class="dl-h">คำถามที่ต้องยืนยัน</h3><ul class="dl-qs">@foreach ($q as $x)<li><i class="bi bi-question-circle" aria-hidden="true"></i>{{ $x }}</li>@endforeach</ul>@endif
            @else
                <x-ui.empty icon="chat-quote" title="ยังไม่มีบทก่อนโทร" text="เขียนประโยคเปิดสายและคำถามไว้ก่อน ตอนโทรจะไม่ต้องนึกสด"><a class="btn btn-soft" href="{{ route('playbook.section', 'talk') }}">ดูตัวอย่างในคู่มือ</a></x-ui.empty>
            @endif
        </x-ui.card>
        @if ($can && ! $off && \App\Services\Ai\OpenRouter::on())<div class="ui-card dl-ai-card">@include('ai.box', ['job' => 'brief', 'id' => $l->id, 'label' => 'ให้ AI ร่างบรีฟก่อนโทร'])</div>@endif
        @if ($l->deals->isNotEmpty() || ($can && $l->status === 'talking' && ! $off))
        <x-ui.card title="ดีล" icon="briefcase" id="deals">
            @if ($can && ! $off && $l->status === 'talking')<x-slot:more><a class="btn btn-sm btn-soft" href="{{ route('deals.create', $l) }}"><i class="bi bi-plus-lg" aria-hidden="true"></i>เปิดดีล</a></x-slot:more> @endif
            @forelse ($l->deals as $d)<a class="dl-ch dl-src" href="{{ route('deals.show', $d) }}"><span class="ti tint-primary"><i class="bi bi-briefcase" aria-hidden="true"></i></span><span class="min-w-0 flex-grow-1"><b>{{ $d->name }}</b><small>{{ \App\Support\Money::show($d->value) }} · พร้อม {{ $d->ready }} จาก 9{{ $d->payments->isNotEmpty() ? ' · '.\App\Models\Deal::PAID[$d->payState()][0] : '' }}</small></span>@if ($d->status === 'open')<x-ui.pill :tone="$d->stage >= 6 ? 'success' : 'info'">{{ \App\Models\Deal::STAGES[$d->stage][0] }}</x-ui.pill>@else<x-ui.pill map="deal" :status="$d->status" />@endif</a>
            @empty<p class="text-muted mb-0">ลูกค้าสนใจแล้ว เปิดดีลเพื่อวางแผนปิดการขาย</p>@endforelse
        </x-ui.card>
        @endif
        @if ($l->inquiries->isNotEmpty())
        <x-ui.card title="คำขอจากหน้าเว็บ" icon="globe2" id="web">@foreach ($l->inquiries as $q)@include('web.row', ['inLead' => true])@endforeach</x-ui.card>
        @endif
        @if ($touches->isNotEmpty())
        <x-ui.card title="การติดต่อ" icon="telephone" id="touches">
            <x-slot:more><a class="btn btn-sm btn-ghost" href="{{ route('calls.index', ['q' => $l->company]) }}">ดูทั้งหมด<i class="bi bi-chevron-right" aria-hidden="true"></i></a></x-slot:more>
            @foreach ($touches as $t)@include($t instanceof \App\Models\Call ? 'calls.row' : 'emails.row', ['c' => $t, 'e' => $t])@endforeach
        </x-ui.card>
        @endif
        <x-ui.card title="ผู้ติดต่อ" icon="people">
            @if ($can && ! $off)<x-slot:more><button type="button" class="btn btn-sm btn-soft" data-ux-form="#contactForm"><i class="bi bi-person-plus" aria-hidden="true"></i>เพิ่มผู้ติดต่อ</button></x-slot:more> @endif
            @forelse ($l->contacts as $c)
                @php $cut = $l->dnc_at || $c->is_blocked; $late = $c->mustInform() && ! $l->dnc_at ? (int) today()->diffInDays($c->informBy(), false) : null; @endphp
                <div class="dl-ch dl-ct"><x-ui.av :name="$c->name" /><span class="min-w-0 flex-grow-1"><b>{{ $c->name }} @if ($c->is_main)<x-ui.pill tone="info">หลัก</x-ui.pill>@endif @if ($c->is_blocked)<x-ui.pill tone="danger" icon="slash-circle">ห้ามติดต่อ</x-ui.pill>@endif</b><small>{{ implode(' · ', array_filter([$c->title, $R[$c->role] ?? null])) ?: 'ยังไม่ระบุตำแหน่ง' }}</small>
                    <small>{{ $c->got_from === 'self' ? 'เจ้าตัวให้มา' : 'หามาเอง' }}{{ $c->origin ? ' จาก '.$c->origin : '' }} {{ $ui::date($c->got_on) }}@if ($c->informed_on) · แจ้งแล้ว {{ $ui::date($c->informed_on) }}@endif</small>@if ($c->mail_ok)<small>{{ \App\Models\Contact::MAIL[$c->mail_ok] }}ให้ส่งอีเมล {{ $ui::date($c->mail_ok_on) }}</small>@endif
                    @if ($cut)<span class="dl-ct-a">@if ($see && ($c->phone || $c->email))<span class="text-muted">{{ implode(' · ', array_filter([$c->phone, $c->email])) }} (เห็นเฉพาะผู้จัดการ)</span>@elseif ($c->phone || $c->email)<span class="text-muted">เบอร์และอีเมลถูกปิด</span>@endif</span>
                    @else<span class="dl-ct-a">@if ($c->phone)<a href="tel:{{ $c->phone_key ?? $c->phone }}"><i class="bi bi-telephone" aria-hidden="true"></i>{{ $c->phone }}</a>@endif @if ($c->email)<a href="mailto:{{ $c->email }}"><i class="bi bi-envelope" aria-hidden="true"></i>{{ $c->email }}</a>@endif</span>@endif
                    @if ($late !== null)<span class="dl-inf {{ $late <= 7 ? 'is-late' : '' }}"><span><i class="bi bi-envelope-paper me-1" aria-hidden="true"></i>{{ $late < 0 ? 'เลยกำหนดแจ้งเจ้าของข้อมูล '.-$late.' วัน' : 'ต้องแจ้งเจ้าของข้อมูลภายใน '.$ui::date($c->informBy()) }}</span>@if ($can)<button type="button" class="btn btn-sm btn-soft" data-ux-form="#informForm" data-title="แจ้ง {{ $c->name }}" data-action="{{ route('leads.contacts.informed', [$l, $c]) }}" data-values="{{ $ui::json(['script' => \App\Support\Privacy::script($c, auth()->user()), 'informed_on' => today()->toDateString(), 'informed_via' => 'call']) }}">บทพูดและบันทึก</button>@endif</span>@endif</span>
                    <div class="dropdown"><button type="button" class="btn btn-light btn-icon" data-bs-toggle="dropdown" aria-label="จัดการ {{ $c->name }}"><i class="bi bi-three-dots" aria-hidden="true"></i></button><div class="dropdown-menu dropdown-menu-end">
                        @if ($can && ! $cut)<button type="button" class="dropdown-item" data-ux-form="#contactForm" data-title="แก้ไขผู้ติดต่อ" data-action="{{ route('leads.contacts.update', [$l, $c]) }}" data-method="PUT" data-values="{{ $ui::json($c->only(['name', 'title', 'role', 'phone', 'email', 'origin', 'is_main', 'got_from']) + ['got_on' => $c->got_on?->format('Y-m-d')]) }}"><i class="bi bi-pencil me-2" aria-hidden="true"></i>แก้ไข</button>@endif
                        @unless ($cut)<button type="button" class="dropdown-item text-danger" data-ux-form="#dncForm" data-title="ห้ามติดต่อ {{ $c->name }}" data-action="{{ route('dnc.contact', [$l, $c]) }}"><i class="bi bi-slash-circle me-2" aria-hidden="true"></i>ห้ามติดต่อคนนี้</button>@endunless
                        @if ($can)<button type="button" class="dropdown-item text-danger" data-ux-post="{{ route('leads.contacts.destroy', [$l, $c]) }}" data-method="DELETE" data-ask="ลบ {{ $c->name }} ออกจากลีดนี้ถาวรใช่ไหม"><i class="bi bi-trash3 me-2" aria-hidden="true"></i>ลบผู้ติดต่อ</button>@endif
                        @can(\App\Support\Permissions::MANAGE)<button type="button" class="dropdown-item text-danger" data-ux-post="{{ route('leads.contacts.forget', [$l, $c]) }}" data-method="DELETE" data-ask="ลบชื่อ เบอร์ และอีเมลของ {{ $c->name }} ออกจากทุกสาย อีเมล และดีลของบริษัทนี้ กู้คืนไม่ได้"><i class="bi bi-person-x me-2" aria-hidden="true"></i>ลบข้อมูลส่วนตัวทั้งหมด</button>@endcan
                        @if ($cut && ! $can)<span class="dropdown-item-text text-muted">ให้ผู้จัดการยกเลิกห้ามติดต่อก่อน</span>@endif
                    </div></div></div>
            @empty
                <x-ui.empty icon="person-plus" title="ยังไม่มีผู้ติดต่อ" text="เพิ่มคนที่จะโทรหา พร้อมเบอร์หรืออีเมล" />
            @endforelse
        </x-ui.card>
        <x-ui.card title="หลักฐาน" icon="patch-check" id="evidence">
            @if ($can)<x-slot:more><button type="button" class="btn btn-sm btn-soft" data-ux-form="#factForm" data-values="{{ $ui::json(['replaces_id' => '']) }}"><i class="bi bi-plus-lg" aria-hidden="true"></i>เพิ่มหลักฐาน</button></x-slot:more> @endif
            @forelse ($live as $f)
                @include('leads.fact')
            @empty
                <x-ui.empty icon="patch-check" title="ยังไม่มีหลักฐาน" text="เก็บสิ่งที่ลูกค้าพูด หรือข้อความจากแหล่งที่อนุมัติแล้ว จะรู้เสมอว่าเรื่องไหนมาจากไหน" />
            @endforelse
            @if ($gone->isNotEmpty())<details class="dl-old"><summary>ชิ้นที่เลิกใช้ {{ $gone->count() }} ชิ้น</summary>@foreach ($gone as $f)@include('leads.fact', ['old' => true])@endforeach</details>@endif
            @if ($l->note)<h3 class="dl-h">โน้ตฝ่ายขาย</h3><p class="dl-pre mb-0">{{ $l->note }}</p>@endif
        </x-ui.card>
        <x-ui.card title="แหล่งข้อมูล" icon="link-45deg">
            @if ($can)<x-slot:more><span class="d-flex gap-2"><button type="button" class="btn btn-sm btn-soft" data-ux-form="#webForm"><i class="bi bi-globe2" aria-hidden="true"></i>ดึงจากเว็บ</button><button type="button" class="btn btn-sm btn-light" data-ux-form="#sourceForm">เพิ่มเอง</button></span></x-slot:more> @endif
            @forelse ($l->sources as $s)
                <a class="dl-ch dl-src" href="{{ route('sources.show', $s) }}"><span class="ti tint-primary"><i class="bi bi-{{ \App\Models\Source::KINDS[$s->kind][1] }}" aria-hidden="true"></i></span><span class="min-w-0 flex-grow-1"><b>{{ $s->title }}</b><small>{{ $s->url ? parse_url($s->url, PHP_URL_HOST).' · ' : '' }}เปิดดู {{ $ui::date($s->seen_on) }}</small></span><x-ui.pill map="source" :status="$s->status" /></a>
            @empty
                <p class="text-muted mb-0">ยังไม่มีแหล่งข้อมูล วางลิงก์เว็บไซต์ลูกค้าแล้วระบบอ่านข้อความมาให้ตรวจ</p>
            @endforelse
        </x-ui.card>
        <x-ui.card title="โซลูชันที่จะคุย" icon="box-seam">
            @forelse ($l->products as $p)
                <div class="dl-ch"><span class="ti tint-primary"><i class="bi bi-box-seam" aria-hidden="true"></i></span><span class="min-w-0 flex-grow-1"><b>{{ $p->name }}</b><small>{{ $p->vendor->name }}{{ $p->category ? ' · '.$p->category->name : '' }}</small>@if ($p->fit)<small>เหมาะกับ {{ \Illuminate\Support\Str::limit($p->fit, 140) }}</small>@endif</span>@if ($p->trashed() || ! $p->is_active || ! $p->vendor->is_active)<x-ui.pill tone="muted">{{ $p->trashed() ? 'ลบแล้ว' : 'ปิดอยู่' }}</x-ui.pill>@endif</div>
            @empty
                <x-ui.empty icon="box-seam" title="ยังไม่ได้เลือกสินค้า" text="เลือกจากแคตตาล็อกอย่างน้อย 1 รายการ" />
            @endforelse
        </x-ui.card>
    </div>
    <div class="min-w-0 d-grid gap-3 align-content-start">
        <x-ui.card title="ความพร้อมก่อนโทร" icon="clipboard-check">
            <div class="dl-rd is-big">@include('leads.ready')@if ($l->isReady())<x-ui.pill tone="success" icon="telephone">พร้อมโทร</x-ui.pill>@endif</div>
            @include('leads.checks')
        </x-ui.card>
        <x-ui.card title="งานในปฏิทิน" icon="calendar3">
            @if ($can)<x-slot:more><a class="btn btn-sm btn-soft" href="{{ route('tasks.create', ['lead' => $l->id]) }}"><i class="bi bi-plus-lg" aria-hidden="true"></i>เพิ่มงาน</a></x-slot:more> @endif
            @forelse ($tasks as $a)@include('tasks.row', ['day' => true])@empty<p class="text-muted mb-0">ไม่มีงานค้าง</p>@endforelse
        </x-ui.card>
        <x-ui.card title="สถานะ" icon="flag">
            @if ($can)<div class="dl-sts">@foreach ($S as $k => $t)<button type="button" class="ux-chip {{ $l->status === $k ? 'is-on' : '' }}" @if ($l->status === $k) aria-pressed="true" @else data-ux-post="{{ route('leads.status', $l) }}" data-method="PUT" data-body="{{ $ui::json(['status' => $k]) }}" @endif>{{ $t }}</button>@endforeach</div>@else<x-ui.pill map="lead" :status="$l->status" />@endif
        </x-ui.card>
        <x-ui.card title="ข้อมูลบริษัท" icon="building">
            <ul class="ui-kv mb-0"><li><span>เบอร์บริษัท</span><b>@if (! $l->phone)-@elseif ($off || $offPhone){{ $see ? $l->phone : 'ถูกปิด' }}@else<a href="tel:{{ $l->phone_key ?? $l->phone }}">{{ $l->phone }}</a>@endif</b></li><li><span>เว็บไซต์</span><b class="text-break">@if ($site)<a href="{{ $site }}" target="_blank" rel="noopener noreferrer">{{ $l->website }}</a>@else-@endif</b></li><li><span>ระบบที่ใช้</span><b>{{ $l->current_system ?: '-' }}</b></li><li><span>แหล่งที่มา</span><b>{{ trim((\App\Models\Lead::SOURCES[$l->source] ?? '').' '.$l->source_note) ?: '-' }}</b></li><li><span>เพิ่มเมื่อ</span><b>{{ $ui::date($l->created_at) }}</b></li></ul>
            @if ($l->about)<p class="dl-pre mt-3 mb-0">{{ $l->about }}</p>@endif
            @if ($l->tags->isNotEmpty())<div class="ux-chips mt-3">@foreach ($l->tags as $t)<a class="ux-chip" href="{{ route('leads.index', ['tag' => $t->id]) }}">{{ $t->name }}</a>@endforeach</div>@endif
        </x-ui.card>
        <x-ui.card title="ประวัติ" icon="clock-history">
            @forelse ($log as $x)<div class="dl-ch"><span class="min-w-0"><b>{{ $x->description }}</b><small>{{ $x->user_name ?? 'ระบบ' }} · {{ $ui::date($x->created_at, 'time') }}</small></span></div>@empty<p class="text-muted mb-0">ยังไม่มีประวัติ</p>@endforelse
        </x-ui.card>
    </div>
</div>
@if ($can && ! $off)
<x-ui.modal id="contactForm" title="เพิ่มผู้ติดต่อ" :action="route('leads.contacts.store', $l)">
    <x-ui.field name="name" id="ct_n" label="ชื่อ" req max="120" />
    <x-ui.field name="title" id="ct_t" label="ตำแหน่ง" max="120" />
    <x-ui.field name="phone" id="ct_p" label="เบอร์โทร" max="30" />
    <x-ui.field name="email" id="ct_e" label="อีเมล" type="email" max="120" />
    <x-ui.field name="role" id="ct_r" label="บทบาทในการซื้อ" type="select" :opts="$R" ph="ยังไม่รู้" />
    <x-ui.field name="got_from" id="ct_g" label="ได้ข้อมูลมาอย่างไร" type="select" :opts="\App\Models\Contact::GOT" value="other" />
    <x-ui.field name="origin" id="ct_o" label="ได้ข้อมูลจาก" max="200" ph="เช่น หน้าเว็บบริษัท" />
    <x-ui.field name="got_on" id="ct_d" label="วันที่ได้ข้อมูล" type="date" :value="today()->toDateString()" :max="today()->toDateString()" />
    <x-ui.field name="is_main" id="ct_m" label="เป็นผู้ติดต่อหลัก" type="switch" />
</x-ui.modal>
<x-ui.modal id="informForm" title="แจ้งเจ้าของข้อมูล" method="PUT" action="#" ok="บันทึกว่าแจ้งแล้ว">
    <div class="ux-field wide"><label for="in_s">บทพูดในสายแรก</label><textarea class="form-control" id="in_s" name="script" rows="7" readonly></textarea><div class="hint">อ่านให้ลูกค้าฟังตอนเริ่มสาย เจ้าของระบบแก้บทได้ที่หน้าตั้งค่า</div></div>
    <x-ui.field name="informed_on" id="in_d" label="วันที่แจ้ง" type="date" req :max="today()->toDateString()" />
    <x-ui.field name="informed_via" id="in_v" label="ช่องทาง" type="select" :opts="\App\Models\Contact::VIA" req />
</x-ui.modal>
@endif
@if ($can)
<x-ui.modal id="factForm" title="เพิ่มหลักฐาน" :action="route('facts.store', $l)">
    <span hidden><input type="hidden" name="replaces_id" value=""></span>
    <x-ui.field name="kind" id="fa_k" label="ชนิด" type="opts" :opts="collect(\App\Models\Fact::KINDS)->map(fn ($k) => $k[0])->all()" value="customer" />
    <x-ui.field name="text" id="fa_t" label="รู้อะไร" type="textarea" rows="3" req max="2000" ph="เช่น มี 8 สาขา ใช้สมุดจดคิว" />
    <x-ui.field name="said_by" id="fa_b" label="ใครพูด" max="160" req="ใส่ชื่อคนที่พูด" data-when="kind=customer" :ph="$l->contacts->first()?->name ?? 'ชื่อคนที่พูด'" />
    <x-ui.field name="said_via" id="fa_v" label="ช่องทาง" type="select" :opts="\App\Models\Fact::VIA" value="call" data-when="kind=customer" />
    <x-ui.field name="happened_on" id="fa_d" label="วันที่พูด" type="date" :value="today()->toDateString()" :max="today()->toDateString()" req data-when="kind=customer" />
    <x-ui.field name="source_id" id="fa_s" label="แหล่งข้อมูลที่อนุมัติแล้ว" type="select" :opts="$ok" ph="เลือก" req="เลือกแหล่งข้อมูล" wide data-when="kind=source" :hint="$ok ? '' : 'ยังไม่มีแหล่งที่อนุมัติ เพิ่มที่การ์ดแหล่งข้อมูลก่อน'" />
    <div class="ux-note wide" data-when="kind=guess"><i class="bi bi-question-circle" aria-hidden="true"></i><span class="grow">ข้อสันนิษฐานไม่นับเป็นข้อมูลอ้างอิง ใช้เตือนตัวเองว่าต้องถามลูกค้า</span></div>
</x-ui.modal>
<x-ui.modal id="endForm" title="เลิกใช้" action="#" ok="เลิกใช้"><x-ui.field name="note" id="en_n" label="เหตุผล" req max="300" wide ph="เช่น ลูกค้าบอกว่าไม่จริง" /></x-ui.modal>
<x-ui.modal id="webForm" title="ดึงข้อความจากเว็บ" :action="route('sources.fetch', $l)" ok="ดึงมาตรวจ" icon="globe2"><x-ui.field name="url" id="wb_u" label="ลิงก์หน้าเว็บ" req en max="500" wide :value="$site" ph="https://example.com/about" hint="อ่านครั้งละ 1 หน้า เช่น หน้าเกี่ยวกับเรา ยังไม่ถูกใช้จนกว่าจะอนุมัติ" /></x-ui.modal>
<x-ui.modal id="sourceForm" title="เพิ่มแหล่งข้อมูล" :action="route('sources.store', $l)" files size="lg">@include('leads.source-fields', ['s' => null])<x-ui.field name="file" id="so_f" label="แนบไฟล์" type="file" hint="รูปหรือ PDF ไม่เกิน 12 MB" /></x-ui.modal>
@endif
@unless ($off)
<x-ui.modal id="dncForm" title="ห้ามติดต่อ" action="#" ok="ตั้งห้ามติดต่อ" icon="slash-circle">@include('dnc.fields')<div class="ux-note t-warning wide"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i><span class="grow">มีผลทันที เบอร์และอีเมลถูกปิด เพิ่มกลับเข้ามาใหม่ก็ไม่ได้ ยกเลิกได้เฉพาะผู้จัดการทีม</span></div></x-ui.modal>
@endunless
@if ($manage)<x-ui.modal id="liftForm" title="ยกเลิกห้ามติดต่อ" action="#" method="PUT" ok="ยกเลิกห้ามติดต่อ">@include('dnc.lift')</x-ui.modal>@endif
@if ($can)<x-ui.modal id="callVoid" title="ยกเลิกบันทึกสาย" action="#" ok="ยกเลิกสายนี้"><x-ui.field name="note" id="cv_n" label="เหตุผล" req max="300" wide ph="เช่น บันทึกผิดบริษัท" hint="ความต้องการที่ยืนยันจากสายนี้จะเลิกนับด้วย" /></x-ui.modal>@endif
@if ($manage)
<x-ui.modal id="ownerForm" title="เปลี่ยนผู้ดูแล" :action="route('leads.assign', $l)" method="PUT">
    <x-ui.field name="owner_id" id="ow_i" label="ผู้ดูแล" type="select" :opts="$owners" :value="$l->owner_id" ph="ไม่มีผู้ดูแล" wide hint="คนที่ได้รับจะเห็นแจ้งเตือนทันที" />
</x-ui.modal>
@endif
@endsection
@push('scripts')<script src="{{ asset('js/dealone.js') }}?v={{ @filemtime(public_path('js/dealone.js')) }}"></script>@endpush
