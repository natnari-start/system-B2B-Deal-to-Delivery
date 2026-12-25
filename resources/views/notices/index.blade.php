@extends('layouts.admin')

@section('title', 'แจ้งเตือน')

@section('content')
@php $ui = \App\Support\Ui\Ui::class; $k = $ui::q('k'); @endphp
<x-ui.head title="แจ้งเตือน" icon="bell" :sub="$new ? 'ยังไม่ได้อ่าน '.$new.' เรื่อง' : 'อ่านครบแล้ว'">
    <a class="btn btn-light" href="{{ route('account') }}#notify"><i class="bi bi-sliders" aria-hidden="true"></i>เลือกเรื่องที่รับ</a>
    @if ($new)<button type="button" class="btn btn-soft" data-ux-post="{{ route('notices.read') }}"><i class="bi bi-check2-all" aria-hidden="true"></i>อ่านทั้งหมด</button>@endif
</x-ui.head>
<div class="ux-chips"><a class="ux-chip {{ $k === '' ? 'is-on' : '' }}" href="{{ route('notices.index') }}">ทั้งหมด</a><a class="ux-chip {{ $k === 'new' ? 'is-on' : '' }}" href="{{ route('notices.index', ['k' => 'new']) }}">ยังไม่อ่าน</a></div>
<div class="ui-table-wrap">
    @if ($rows->isEmpty())
        <x-ui.empty icon="bell" :title="$k === 'new' ? 'ไม่มีเรื่องที่ยังไม่อ่าน' : 'ยังไม่มีแจ้งเตือน'" text="เรื่องที่ต้องดูแลจะขึ้นที่นี่ และส่งเข้า LINE หรือ Telegram ถ้าผูกไว้" />
    @else
        <div class="dl-nts">@foreach ($rows as $n)@include('notices.row')@endforeach</div>
        <x-ui.pager :page="$rows" unit="เรื่อง" :sizes="[20, 50, 100]" />
    @endif
</div>
@endsection
