@extends('layouts.admin')

@section('title', 'แผนทุกฉบับ')
@section('page-title', 'แผนทุกฉบับ')
@section('no-page-head', '1')

@section('content')
@php $D = \App\Support\Ui\Ui::class; @endphp
<x-ui.head title="แผนทุกฉบับ" icon="clock-history" :sub="$d->name.' · '.$d->lead->company"><a class="btn btn-light" href="{{ route('deals.show', $d) }}">กลับไปที่ดีล</a></x-ui.head>
<div class="dl-plans">@forelse ($plans as $p)<x-ui.card :title="'ฉบับที่ '.$p->no" icon="signpost-split">
    <x-slot:more><x-ui.pill>{{ $p->author?->name ?? 'ระบบ' }} {{ $D::date($p->created_at, 'time') }}</x-ui.pill></x-slot:more>
    @include('deals.plan-kv')
    <p class="text-muted mt-3 mb-0">ตอนบันทึกอยู่ขั้น{{ \App\Models\Deal::STAGES[$p->stage][0] }} ลูกค้ายืนยันแล้ว {{ collect($p->checks)->where('counts', true)->count() }} จาก 9 เรื่อง</p>
</x-ui.card>@empty<div class="ui-card"><x-ui.empty icon="signpost-split" title="ยังไม่มีแผน" text="กดแก้ไขแผนที่หน้าดีลเพื่อเริ่มฉบับแรก" /></div>@endforelse</div>
<x-ui.pager :page="$plans" unit="ฉบับ" />
@endsection
