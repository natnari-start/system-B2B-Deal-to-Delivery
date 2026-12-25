@extends('layouts.admin')

@section('title', 'ดีล')

@section('content')
@php
    $D = \App\Support\Ui\Ui::class; $M = \App\Support\Money::class; $S = \App\Models\Deal::STAGES; $P = \App\Models\Deal::PAID; $now = (int) $D::q('stage');
    $filters = [['name' => 'stage', 'label' => 'ขั้น', 'opts' => array_map(fn ($s) => $s[0], $S)], ['name' => 'blocker', 'label' => 'จุดติด', 'opts' => \App\Models\Deal::BLOCKERS], ['name' => 'owner', 'label' => 'ผู้ดูแล', 'opts' => $owners], ['name' => 'status', 'label' => 'สถานะ', 'all' => 'กำลังทำ', 'opts' => ['paused' => 'พักไว้', 'lost' => 'ไม่ได้งาน', 'all' => 'ทั้งหมด']]];
@endphp
<x-ui.head title="ดีล" icon="briefcase" sub="งานขายที่กำลังทำ เห็นขั้นและงานถัดไปของทุกราย" />
<x-ui.list key="deals" unit="ดีล" side>
    <x-slot:kpis><nav class="dl-pipe" aria-label="จำนวนดีลแต่ละขั้น">@foreach ($S as $i => $s)@php $x = $per->get($i); @endphp<a class="{{ $now === $i ? 'is-on' : '' }}" href="{{ $D::url(['stage' => $now === $i ? null : $i, 'status' => null]) }}" @if ($now === $i) aria-current="true" @endif><span>{{ $s[0] }}</span><b>{{ number_format($x->n ?? 0) }}</b><small>{{ $M::show((int) ($x->v ?? 0)) }}</small></a>@endforeach</nav></x-slot:kpis>
    <x-slot:filter><x-ui.filter ph="ค้นหาชื่อดีล บริษัท สินค้า หรือเลขอ้างอิง" :fields="$filters" /></x-slot:filter>
    <x-slot:views><x-ui.views :items="[['label' => 'กำลังทำ', 'q' => ''], ['label' => 'ของฉัน', 'q' => 'owner='.$me], ['label' => 'ยังไม่มีงานถัดไป', 'q' => 'k=idle'], ['label' => 'ลูกค้าเงียบ', 'q' => 'k=quiet'], ['label' => 'ใกล้ครบกำหนดชำระ', 'q' => 'k=due'], ['label' => 'พักไว้', 'q' => 'status=paused']]" /></x-slot:views>
    <x-slot:chips><x-ui.chips :fields="$filters" /></x-slot:chips>
    <div class="ui-table-wrap">
        @if ($rows->isEmpty())
            <x-ui.empty icon="briefcase" :title="$any ? 'ไม่พบดีลที่ค้นหา' : 'ยังไม่มีดีล'" :text="$any ? 'ลองใช้คำอื่น หรือเอาตัวกรองออก' : 'เปิดดีลจากหน้าลีดที่กำลังคุยอยู่ เมื่อลูกค้าสนใจสินค้าแล้ว'"><a class="btn btn-soft" href="{{ $any ? route('deals.index') : route('leads.index', ['status' => 'talking']) }}">{{ $any ? 'ล้างตัวกรอง' : 'ดูลีดที่กำลังคุย' }}</a></x-ui.empty>
        @else
            <div class="table-responsive"><table class="table ui-table ux-rows">
                <thead><tr><x-ui.th sort="name">ดีล</x-ui.th><x-ui.th sort="stage">ขั้น</x-ui.th><x-ui.th sort="value">มูลค่า</x-ui.th><x-ui.th col="ความพร้อม" sort="ready">ความพร้อม</x-ui.th><x-ui.th col="งานถัดไป" sort="review">งานถัดไป</x-ui.th><x-ui.th col="ผู้ดูแล">ผู้ดูแล</x-ui.th></tr></thead>
                <tbody>@foreach ($rows as $d)
                    <tr data-id="{{ $d->id }}" data-panel="{{ route('deals.panel', $d) }}" tabindex="0">
                        <td data-m="lead"><div class="t-cell"><x-ui.av :name="$d->lead->company" /><div class="min-w-0"><b class="t-main" title="{{ $d->name }}">{{ $d->name }}</b><span class="t-sub">{{ $d->lead->company }}</span></div></div></td>
                        <td data-m="tag">@if ($d->status === 'open')<x-ui.pill :tone="$d->stage >= 6 ? 'success' : 'info'">{{ $S[$d->stage][0] }}</x-ui.pill>@else<x-ui.pill map="deal" :status="$d->status" />@endif</td>
                        <td data-m="end"><b>{{ $M::show($d->value) }}</b>@if ($d->payments->isNotEmpty())<span class="t-sub">{{ $P[$d->payState()][0] }}</span>@endif</td>
                        <td><span class="dl-rd"><span class="dl-ready {{ $d->ready === 9 ? 'is-ok' : '' }}"><i style="width:{{ round($d->ready / 9 * 100) }}%"></i></span>{{ $d->ready }} จาก 9</span></td>
                        <td>@if ($d->next_step && $d->running())<span class="t-main">{{ $d->next_step }}</span><span class="t-sub {{ $d->review_at?->lt(today()) ? 'text-danger' : '' }}">{{ $D::date($d->review_at) }}</span>@elseif ($d->running())<span class="dl-dup">ยังไม่มีแผน</span>@else<span class="text-muted">-</span>@endif</td>
                        <td>{{ $d->lead->owner?->name ?? 'ไม่มีผู้ดูแล' }}</td>
                    </tr>@endforeach</tbody>
            </table></div>
            <x-ui.pager :page="$rows" unit="ดีล" />
        @endif
    </div>
</x-ui.list>
@endsection
