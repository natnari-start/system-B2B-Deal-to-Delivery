@extends('layouts.admin')

@section('title', 'ยังไม่พร้อมโทร')

@section('content')
<x-ui.head title="ยังไม่พร้อมโทร" icon="pencil-square" sub="รายที่ขาดน้อยที่สุดอยู่บนสุด กรอกครบ 5 ข้อแล้วจะหายไปจากหน้านี้เอง" />
<div class="ux-chips mb-3"><a class="ux-chip {{ $all ? '' : 'is-on' }}" href="{{ route('leads.prep') }}">ของฉัน</a><a class="ux-chip {{ $all ? 'is-on' : '' }}" href="{{ route('leads.prep', ['who' => 'all']) }}">ทั้งทีม</a></div>
@if ($rows->isEmpty())
    <x-ui.card><x-ui.empty icon="check2-circle" title="ไม่มีลีดที่ต้องเตรียมเพิ่ม" :text="$all ? 'ลีดที่กำลังดูแลพร้อมโทรครบแล้ว' : 'ลีดของคุณพร้อมโทรครบแล้ว'"><a class="btn btn-primary" href="{{ route('leads.index', ['k' => 'ready']) }}">ดูลีดที่พร้อมโทร</a></x-ui.empty></x-ui.card>
@else
    <div class="dl-prep">@foreach ($rows as $l)
        <x-ui.card>
            <div class="dl-prep-h"><x-ui.av :name="$l->company" /><span class="min-w-0 flex-grow-1"><a class="t-main" href="{{ route('leads.show', $l) }}">{{ $l->company }}</a><small>{{ $l->industry?->name ?? 'ยังไม่ระบุอุตสาหกรรม' }}{{ $all ? ' · '.($l->owner?->name ?? 'ไม่มีผู้ดูแล') : '' }}</small></span><span class="dl-rd">@include('leads.ready')</span></div>
            @include('leads.checks', ['only' => true, 'can' => $l->editableBy(auth()->user())])
        </x-ui.card>
    @endforeach</div>
    @if ($rows->hasPages())<div class="ui-table-wrap mt-3"><x-ui.pager :page="$rows" unit="ราย" :sizes="[20]" /></div>@endif
@endif
@endsection
