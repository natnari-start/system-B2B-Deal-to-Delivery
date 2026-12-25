@extends('layouts.admin')

@section('title', 'ฉบับของคู่มือขาย')
@section('page-title', 'ฉบับของคู่มือขาย')
@section('no-page-head', '1')

@section('content')
@php $D = \App\Support\Ui\Ui::class; @endphp
<x-ui.head title="ฉบับของคู่มือขาย" icon="clock-history" sub="ทุกฉบับเปิดอ่านได้เสมอ แผนของดีลจำเลขฉบับที่ใช้ตอนวางแผน"><a class="btn btn-light" href="{{ route('playbook.index') }}">กลับไปที่คู่มือ</a></x-ui.head>
<div class="ui-card">@foreach ($rows as $v)
    <div class="dl-ch dl-touch dl-ver"><span class="ti tint-primary"><b>{{ $v->no }}</b></span><span class="min-w-0 flex-grow-1"><b>ฉบับที่ {{ $v->no }} @if ($v->no === $live->no)<x-ui.pill tone="success" icon="check2">ใช้อยู่</x-ui.pill>@endif</b>@if ($v->note)<span class="d-block">{{ $v->note }}</span>@endif<small>{{ \App\Models\PlaybookVersion::ORIGINS[$v->origin] ?? '' }} · {{ $v->author?->name ?? 'ระบบ' }} · {{ $D::date($v->published_at, 'time') }}</small>@if ($diff[$v->no])<small>เปลี่ยนจากฉบับที่ {{ $v->base_no }}: {{ implode(', ', $diff[$v->no]) }}</small>@endif</span>
        <span class="dl-acts"><a class="btn btn-sm btn-soft" href="{{ route('playbook.index', $v->no === $live->no ? [] : ['v' => $v->no]) }}">เปิดอ่าน</a>@can(\App\Support\Permissions::CATALOG)@if ($v->no !== $live->no)<button type="button" class="btn btn-sm btn-light" data-ux-post="{{ route('playbook.restore', $v->no) }}" data-ask-tone="info" data-ask="กลับไปใช้เนื้อหาของฉบับที่ {{ $v->no }} ?" data-ask-text="ระบบเผยแพร่เป็นฉบับใหม่ให้ทันที ฉบับที่ใช้อยู่ตอนนี้ยังเปิดดูได้">ย้อนมาใช้</button>@endif @endcan</span></div>
@endforeach</div>
<x-ui.pager :page="$rows" unit="ฉบับ" />
@endsection
