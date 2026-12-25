@extends('layouts.admin')

@section('title', 'รวมลีด')
@section('page-title', 'รวม '.$l->company)
@section('no-page-head', '1')

@section('content')
<x-ui.head title="รวมลีดที่ซ้ำ" icon="intersect" :sub="'เลือกรายที่จะเก็บไว้ ข้อมูลของ '.$l->company.' จะย้ายไปรวมที่นั่น'"><a class="btn btn-light" href="{{ route('leads.show', $l) }}">ยกเลิก</a></x-ui.head>
<div class="ux-note"><i class="bi bi-info-circle" aria-hidden="true"></i><span class="grow">ผู้ติดต่อ แท็ก สินค้า และโน้ตย้ายไปทั้งหมด ช่องที่รายปลายทางมีข้อมูลแล้วไม่ถูกทับ รวมแล้วแยกกลับไม่ได้</span></div>
<form method="get" class="ui-filter" role="search"><div class="f-search"><i class="bi bi-search" aria-hidden="true"></i><input type="search" class="form-control" name="q" value="{{ $q }}" placeholder="ค้นหาลีดที่จะเก็บไว้" aria-label="ค้นหาลีดที่จะเก็บไว้"></div><div class="f-actions"><button type="submit" class="btn btn-soft">ค้นหา</button></div></form>
<x-ui.card :title="$q === '' ? 'รายที่น่าจะซ้ำ' : 'ผลการค้นหา'" icon="building">
    @forelse ($rows as $r)
        @php $x = $r['lead']; $c = $x->contacts->first(); @endphp
        <div class="dl-ch"><x-ui.av :name="$x->company" /><span class="min-w-0 flex-grow-1"><b>{{ $x->company }}</b><small>{{ implode(' · ', array_filter([$r['why'], $x->owner ? 'ผู้ดูแล '.$x->owner->name : 'ไม่มีผู้ดูแล', $c?->name, $x->score().'/5'])) }}</small></span><button type="button" class="btn btn-soft" data-ux-post="{{ route('leads.merge.do', [$l, $x]) }}" data-ask="รวม {{ $l->company }} เข้ากับ {{ $x->company }} ใช่ไหม" data-ask-text="รวมแล้วแยกกลับไม่ได้" data-ask-ok="รวมลีด" data-ask-tone="primary">เก็บรายนี้</button></div>
    @empty
        <x-ui.empty icon="search" :title="$q === '' ? 'ไม่พบรายที่น่าจะซ้ำ' : 'ไม่พบลีดที่ค้นหา'" text="พิมพ์ชื่อบริษัท ผู้ติดต่อ หรือเบอร์ เพื่อหารายที่จะเก็บไว้" />
    @endforelse
</x-ui.card>
@endsection
