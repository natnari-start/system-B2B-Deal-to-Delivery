@extends('layouts.admin')

@section('title', 'บันทึกการโทร')
@section('page-title', 'เลือกบริษัท')
@section('no-page-head', '1')

@section('content')
@php $ui = \App\Support\Ui\Ui::class; @endphp
<x-ui.head title="บันทึกการโทร" icon="telephone-plus" sub="โทรหาบริษัทไหน" />
<form method="get" class="ui-filter" role="search"><div class="f-search"><i class="bi bi-search" aria-hidden="true"></i><input type="search" class="form-control" name="q" value="{{ $q }}" placeholder="ชื่อบริษัท หรือชื่อผู้ติดต่อ" aria-label="ค้นหาบริษัท"></div><div class="f-actions"><button type="submit" class="btn btn-soft">ค้นหา</button></div></form>
<x-ui.card :title="$q === '' ? 'ที่น่าจะเพิ่งโทร' : 'ผลการค้นหา'" icon="building">
    @forelse ($rows as $l)
        @php $c = $l->contacts->first(fn ($x) => $x->phone_key && ! $x->is_blocked); @endphp
        <a class="dl-ch dl-src" href="{{ route('calls.create', $l) }}"><x-ui.av :name="$l->company" /><span class="min-w-0 flex-grow-1"><b>{{ $l->company }}</b><small>{{ implode(' · ', array_filter([$c?->name, $l->industry?->name, $l->follow_on ? 'ติดตาม '.$ui::date($l->follow_on) : null])) }}</small></span><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
    @empty
        <x-ui.empty icon="building" title="ไม่พบบริษัท" text="เห็นเฉพาะลีดที่คุณดูแล และไม่รวมรายที่ห้ามติดต่อ"><a class="btn btn-primary" href="{{ route('leads.create') }}">เพิ่มลีด</a></x-ui.empty>
    @endforelse
</x-ui.card>
@endsection
