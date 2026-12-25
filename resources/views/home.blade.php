@extends('layouts.admin')

@section('title', 'หน้าหลัก')

@section('content')
@php
    $ui = \App\Support\Ui\Ui::class; $P = \App\Support\Permissions::class;
    $h = (int) now()->format('G');
    $greet = $h < 11 ? 'สวัสดีตอนเช้า' : ($h < 13 ? 'สวัสดีตอนเที่ยง' : ($h < 17 ? 'สวัสดีตอนบ่าย' : 'สวัสดีตอนเย็น'));
    $day = ['อาทิตย์', 'จันทร์', 'อังคาร', 'พุธ', 'พฤหัสบดี', 'ศุกร์', 'เสาร์'][now()->dayOfWeek];
    $left = collect($steps)->where('done', false)->count();
    $M = \App\Support\Money::class; $icons = ['tech' => 'cpu', 'price' => 'tags', 'decider' => 'person-exclamation', 'budget' => 'hourglass-split', 'docs' => 'file-earmark-text', 'contract' => 'file-lock', 'legal' => 'bank', 'silent' => 'chat-dots'];
    $say = $mine ? array_filter([$mine['n_today'] ? 'งานวันนี้ '.$mine['n_today'].' งาน' : null, $mine['n_late'] ? 'เลยกำหนด '.$mine['n_late'].' งาน' : null, ($sale['idle'] ?? 0) ? 'ดีลไม่มีงานถัดไป '.$sale['idle'].' ดีล' : null]) : [];
    $lead = ! $ws ? 'บัญชีนี้ยังไม่ได้อยู่ในพื้นที่ทำงานใด แจ้งผู้จัดการหรือเจ้าของระบบให้ส่งคำเชิญ'
        : ($say ? implode(' · ', $say).' ในพื้นที่ '.$ws->name : 'ไม่มีงานค้าง กำลังเปิดพื้นที่ '.$ws->name.' ในบทบาท'.auth()->user()->roleLabel());
@endphp
@if ($owner)<div class="ux-note t-warning mb-3" data-http-only hidden><i class="bi bi-shield-exclamation" aria-hidden="true"></i><span class="grow"><b>เว็บนี้ยังไม่ได้ใช้ https</b> รหัสผ่านและข้อมูลลูกค้าอาจถูกดักอ่านได้ เปิด SSL ในแผงควบคุมของโฮสต์ แล้วเข้าด้วยลิงก์ที่ขึ้นต้นด้วย https</span></div>@endif

<x-ui.hello :img="\App\Support\Artwork::url('home')" :title="$greet.' '.auth()->user()->name" :when="'วัน'.$day.'ที่ '.$ui::date(now(), 'full')" :lead="$lead">
    @if ($leads)<a class="btn btn-primary btn-lg" href="{{ route('calls.pick') }}"><i class="bi bi-telephone-plus" aria-hidden="true"></i>บันทึกการโทร</a><a class="btn btn-glass btn-lg" href="{{ route('leads.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i>เพิ่มลีด</a>@endif
    @if ($team && ! $leads)<a class="btn {{ $leads ? 'btn-glass' : 'btn-primary' }} btn-lg" href="{{ route('settings.team.index', ['open' => 'inviteForm']) }}"><i class="bi bi-person-plus" aria-hidden="true"></i>เชิญสมาชิก</a>@endif
    <a class="btn {{ $team || $leads ? 'btn-glass' : 'btn-primary' }} btn-lg" href="{{ route('guide.index') }}">วิธีใช้</a>
    @if ($leads)
        <x-slot:side>
            @if ($c = $mine['clock'])<x-ui.tile label="นัดถัดไป" :n="$c->starts_at->isToday() ? $c->starts_at->format('H:i') : \Illuminate\Support\Str::beforeLast($ui::date($c->starts_at), ' ')" icon="clock" :sub="$c->title.($c->lead ? ' '.$c->lead->company : '')" :href="route('tasks.show', $c)" />@endif
            <x-ui.tile label="พร้อมโทร" :n="$leads['ok']" icon="telephone" sub="เตรียมครบ 5 ข้อ" :href="route('leads.index', $leads['q'] + ['k' => 'ready'])" />
            <x-ui.tile label="งวดชำระเดือนนี้" :n="$M::show($sale['due']['amount'])" icon="cash-coin" :sub="'รับครบแล้ว '.$sale['due']['full'].' จาก '.$sale['due']['n'].' งวด'" :href="route('reports.show', 'pay')" />
        </x-slot:side>
    @elseif ($team)
        <x-slot:side>
            <x-ui.tile label="สมาชิก" :n="$team['members']" icon="people" sub="ใช้งานได้ในพื้นที่นี้" :href="route('settings.team.index')" />
            <x-ui.tile label="รอตอบรับ" :n="$team['invites']->count()" icon="envelope-paper" sub="คำเชิญที่ยังไม่ได้ใช้" :href="route('settings.team.index')" />
            <x-ui.tile label="เข้าใช้ 7 วัน" :n="$team['week']" icon="activity" :sub="'จาก '.$team['members'].' คน'" :href="route('settings.team.index', ['sort' => 'login', 'dir' => 'desc'])" />
        </x-slot:side>
    @endif
</x-ui.hello>

<x-ui.easy :items="[
    ['label' => 'ลีดที่พร้อมโทร', 'sub' => 'เปิดดูบทก่อนโทร', 'icon' => 'telephone', 'url' => route('leads.index', ($leads['q'] ?? []) + ['k' => 'ready']), 'visible' => (bool) $leads],
    ['label' => 'บันทึกการโทร', 'sub' => 'จดผลหลังวางสาย', 'icon' => 'telephone-plus', 'url' => route('calls.pick'), 'visible' => (bool) $leads],
    ['label' => 'เพิ่มลีด', 'sub' => 'บริษัทที่อยากขาย', 'icon' => 'building-add', 'url' => route('leads.create'), 'visible' => (bool) $leads],
    ['label' => 'แคตตาล็อก', 'sub' => 'สินค้าที่ขายได้', 'icon' => 'box-seam', 'url' => route('catalog.index')],
    ['label' => 'เชิญสมาชิก', 'sub' => 'ส่งลิงก์ให้เข้าร่วมทีม', 'icon' => 'person-plus', 'url' => route('settings.team.index', ['open' => 'inviteForm']), 'visible' => (bool) $team],
    ['label' => 'แจ้งเตือน', 'sub' => 'เรื่องที่ระบบบอก', 'icon' => 'bell', 'url' => route('notices.index')],
    ['label' => 'วิธีใช้', 'sub' => 'อ่านทีละขั้น', 'icon' => 'question-circle', 'url' => route('guide.index')],
    ['label' => 'บัญชีของฉัน', 'sub' => 'รหัสผ่านและ LINE', 'icon' => 'person-circle', 'url' => route('account')],
]" />

@if ($sale)
    <x-ui.kpis :items="[
        ['label' => $leads['all'] ? 'กำลังขาย' : 'ดีลของฉัน', 'num' => $M::show($sale['selling']['v']), 'sub' => $sale['selling']['n'].' ดีล', 'icon' => 'briefcase', 'lead' => true, 'url' => route('reports.show', 'stage')],
        ['label' => 'ปิดได้เดือนนี้', 'num' => $M::show($sale['won']['v']), 'sub' => $sale['won']['n'].' ดีล', 'icon' => 'trophy', 'tint' => 'success', 'url' => route('reports.show', ['won', 'from' => $sale['month'], 'to' => $sale['today']])],
        ['label' => 'งานฉันวันนี้', 'num' => $mine['n_today'], 'unit' => 'งาน', 'sub' => 'เสร็จแล้ว '.$mine['done'], 'icon' => 'calendar-check', 'url' => route('tasks.index')],
        ['label' => 'เลยกำหนด', 'num' => $mine['n_late'], 'unit' => 'งาน', 'sub' => $mine['n_late'] ? 'เก่าสุด '.\Illuminate\Support\Str::beforeLast($ui::date($mine['late'][0]->starts_at), ' ') : 'ไม่มีงานค้าง', 'icon' => 'calendar-x', 'tint' => 'danger', 'url' => route('tasks.index')],
        ['label' => 'โทรสัปดาห์นี้', 'num' => $sale['calls'], 'unit' => 'สาย', 'sub' => 'ได้คุย '.$sale['talked'], 'icon' => 'telephone', 'tint' => 'purple', 'url' => route('reports.show', ['activity', 'from' => $sale['week'], 'to' => $sale['today']])],
        ['label' => 'ลูกค้าเงียบ', 'num' => $sale['quiet'], 'unit' => 'ดีล', 'sub' => 'ตั้งแต่ '.\App\Models\Deal::quietDays().' วัน', 'icon' => 'chat-dots', 'tint' => 'warning', 'url' => route('deals.index', $leads['q'] + ['k' => 'quiet'])],
    ]" />
@endif

<div class="ui-row c-3e dl-3">
    @if ($left)
        <x-ui.card title="เริ่มต้นใช้งาน" icon="rocket-takeoff" id="homeStart">
            <div data-home-start="{{ $ui::json($steps) }}"></div>
        </x-ui.card>
    @endif
    <x-ui.card title="ต้องทำวันนี้" icon="check2-square" id="homeLatest" :hidden="$left > 0">
        @if ($todo)
            <ul class="ux-todo">@foreach ($todo as $t)<li><span class="ti tint-{{ $t['tint'] }}"><i class="bi bi-{{ $t['icon'] }}" aria-hidden="true"></i></span><span class="min-w-0"><b>{{ $t['title'] }}</b><small>{{ $t['sub'] }}</small></span><span class="act"><a class="btn btn-sm btn-soft" href="{{ $t['url'] }}" aria-label="{{ $t['go'] }} {{ $t['title'] }}">{{ $t['go'] }}</a></span></li>@endforeach</ul>
        @else
            <x-ui.empty icon="cup-hot" title="ไม่มีเรื่องค้าง" text="เรื่องที่ต้องดูแลจะขึ้นตรงนี้เอง" />
        @endif
    </x-ui.card>
    @if ($mine)
        <x-ui.card title="นัดและกำหนดการ" icon="calendar-week">
            <x-slot:more><a class="btn btn-sm btn-ghost" href="{{ route('tasks.index') }}">ปฏิทิน<i class="bi bi-chevron-right" aria-hidden="true"></i></a></x-slot:more>
            @forelse ($mine['next'] as $a)@include('tasks.row', ['day' => ! $a->starts_at->isToday(), 'who' => false])@empty<x-ui.empty icon="calendar-check" title="ไม่มีนัดข้างหน้า" text="นัดจากการโทรและแผนของดีลขึ้นที่นี่เอง"><a class="btn btn-soft" href="{{ route('tasks.create') }}">เพิ่มงาน</a></x-ui.empty>@endforelse
        </x-ui.card>
    @endif
    @if ($sale)
        <x-ui.card title="จุดที่ดีลติดอยู่" icon="signpost-split">
            <x-slot:more><a class="btn btn-sm btn-ghost" href="{{ route('reports.show', 'stuck') }}">รายงาน<i class="bi bi-chevron-right" aria-hidden="true"></i></a></x-slot:more>
            @forelse (array_slice(array_diff_key($sale['blockers'], ['' => 1]), 0, 6, true) as $b => $n)<a class="dl-gl" href="{{ route('deals.index', $leads['q'] + ['k' => 'selling', 'blocker' => $b]) }}"><span class="ti tint-warning"><i class="bi bi-{{ $icons[$b] ?? 'signpost' }}" aria-hidden="true"></i></span><span class="l">{{ \App\Models\Deal::BLOCKERS[$b] ?? $b }}</span><b>{{ $n }} ดีล</b></a>@empty<x-ui.empty icon="signpost-split" title="ยังไม่มีจุดติด" text="เลือกจุดติดตอนบันทึกแผนของดีล" />@endforelse
        </x-ui.card>
    @elseif ($team)
        <x-ui.card title="คำเชิญที่รอตอบรับ" icon="envelope-paper">
            <x-slot:more><a class="btn btn-sm btn-ghost" href="{{ route('settings.team.index') }}">ดูทีม<i class="bi bi-chevron-right" aria-hidden="true"></i></a></x-slot:more>
            @forelse ($team['invites']->take(4) as $i)
                <div class="dl-ch"><x-ui.av :name="$i->email" /><span class="min-w-0 flex-grow-1"><b class="text-truncate d-block">{{ $i->email }}</b><small>{{ $i->role->label }} · {{ $i->state() === 'expired' ? 'หมดอายุ' : 'ถึง' }} {{ $ui::date($i->expires_at) }}</small></span><x-ui.pill map="invite" :status="$i->state()" /></div>
            @empty
                <x-ui.empty icon="envelope-check" title="ไม่มีคำเชิญค้าง" text="คนที่เชิญไว้เข้าร่วมครบแล้ว" />
            @endforelse
        </x-ui.card>
    @else
        <x-ui.card title="แนะนำให้อ่าน" icon="signpost-2">
            <ol class="guide-path-list dl-path">@foreach ($path as $t)<li><a href="{{ route('guide.show', $t['key']) }}"><span class="step-no">{{ $loop->iteration }}</span><span class="min-w-0"><strong>{{ $t['title'] }}</strong><small>{{ $t['sub'] }}</small></span></a></li>@endforeach</ol>
        </x-ui.card>
    @endif
</div>

@if ($sale)
    <div class="ui-row c-8-4">
        <x-ui.card title="การโทร 14 วัน" icon="graph-up">
            <x-ui.chart type="line" :labels="array_sum($sale['flow']['calls']) ? $sale['flow']['labels'] : []" :series="[['name' => 'โทร', 'values' => $sale['flow']['calls'], 'area' => 1], ['name' => 'ได้คุย', 'values' => $sale['flow']['talked']]]" unit="int" :height="250" empty="บันทึกการโทรแล้วกราฟจะขึ้นตรงนี้" />
        </x-ui.card>
        <x-ui.card title="ดีลตามขั้น" icon="bar-chart-steps">
            <x-slot:more><a class="btn btn-sm btn-ghost" href="{{ route('reports.show', 'stage') }}">รายงาน<i class="bi bi-chevron-right" aria-hidden="true"></i></a></x-slot:more>
            <x-ui.chart type="seg" :items="$sale['stages']" unit="ดีล" empty="เปิดดีลแล้วจะเห็นสัดส่วนตรงนี้" />
        </x-ui.card>
    </div>
@endif

<div class="ui-row {{ $sale && $team ? 'c-3e dl-3' : ($sale ? 'c-2' : 'c-1') }}">
    @if ($sale)
        <x-ui.card title="โทรได้เลย" icon="telephone">
            <x-slot:more><a class="btn btn-sm btn-ghost" href="{{ route('leads.index', $leads['q'] + ['k' => 'ready']) }}">ดูทั้งหมด<i class="bi bi-chevron-right" aria-hidden="true"></i></a></x-slot:more>
            @forelse ($leads['calls'] as $l)
                @php $c = $l->contacts->first(fn ($x) => $x->phone_key); @endphp
                <div class="dl-ch"><x-ui.av :name="$l->company" /><span class="min-w-0 flex-grow-1"><a class="dl-lk" href="{{ route('leads.show', $l) }}">{{ $l->company }}</a><small>{{ $leads['all'] ? ($l->owner?->name ?? 'ไม่มีผู้ดูแล') : ($c?->name ?? $l->industry?->name) }}</small></span>@if ($c)<a class="btn btn-soft btn-icon" href="tel:{{ $c->phone_key }}" aria-label="โทรหา {{ $c->name }}"><i class="bi bi-telephone" aria-hidden="true"></i></a>@endif</div>
            @empty
                <x-ui.empty icon="telephone" title="ยังไม่มีลีดที่พร้อมโทร" text="เตรียมข้อมูลครบ 5 ข้อแล้วจะขึ้นตรงนี้"><a class="btn btn-soft" href="{{ route('leads.prep') }}">ดูรายที่ต้องเตรียม</a></x-ui.empty>
            @endforelse
        </x-ui.card>
    @endif
    <x-ui.card :title="$all ? 'ความเคลื่อนไหวล่าสุด' : 'รายการล่าสุดของฉัน'" icon="clock-history">
        @if ($all)<x-slot:more><a class="btn btn-sm btn-ghost" href="{{ route('settings.audit.index') }}">ดูทั้งหมด<i class="bi bi-chevron-right" aria-hidden="true"></i></a></x-slot:more> @endif
        @forelse ($recent as $r)
            <div class="dl-ch"><span class="ti tint-primary"><i class="bi bi-{{ $r->group()[1] }}" aria-hidden="true"></i></span><span class="min-w-0 flex-grow-1"><b class="text-truncate d-block">{{ $r->description }}</b><small>{{ $all ? ($r->user_name ?? 'ระบบ').' · ' : '' }}{{ $ui::date($r->created_at, 'time') }}</small></span></div>
        @empty
            <x-ui.empty icon="clock-history" title="ยังไม่มีรายการ" text="สิ่งที่ทำในระบบจะขึ้นตรงนี้" />
        @endforelse
    </x-ui.card>
    @if ($sale && $team)
        <x-ui.card title="สมาชิกตามบทบาท" icon="pie-chart">
            <x-ui.chart type="seg" :items="$team['roles']" unit="คน" empty="เชิญสมาชิกแล้วจะเห็นสัดส่วนตรงนี้" />
        </x-ui.card>
    @endif
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/home.js') }}?v={{ @filemtime(public_path('js/home.js')) }}"></script>
@endpush
