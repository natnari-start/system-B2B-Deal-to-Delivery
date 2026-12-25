@extends('layouts.admin')

@section('title', 'ย้ายขั้น')
@section('page-title', 'ย้ายขั้น')
@section('no-page-head', '1')

@section('content')
@php $D = \App\Support\Ui\Ui::class; $S = \App\Models\Deal::STAGES; $t = today()->toDateString(); $back = $to < $d->stage; $stuck = in_array(3, $need, true) && $miss; $who = $l->contacts->firstWhere('role', 'decider')?->name ?? $l->contacts->first()?->name; @endphp
<x-ui.head :title="($back ? 'ถอยไปขั้น' : 'ย้ายไปขั้น').$S[$to][0]" icon="signpost-split" :sub="$d->name.' · ตอนนี้อยู่ขั้น'.$S[$d->stage][0]"><a class="btn btn-light" href="{{ route('deals.show', $d) }}">ยกเลิก</a></x-ui.head>
@include('deals.steps', ['can' => true])
@if ($errors->has('to'))<div class="ux-note t-danger"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i><span class="grow">{{ $errors->first('to') }}</span></div>@endif
@if (count($need) > 1)<div class="ux-note"><i class="bi bi-info-circle" aria-hidden="true"></i><span class="grow">ข้ามขั้นได้ แต่ต้องมีหลักฐานของทุกขั้นที่ข้าม</span></div>@endif
<form method="POST" action="{{ route('deals.move', $d) }}" class="ux-form is-plain" novalidate>
    @csrf<input type="hidden" name="to" value="{{ $to }}"><input type="hidden" name="from" value="{{ $d->stage }}">
    <div class="ui-card">
        @if ($back)<section class="ux-sec"><div class="ux-fields"><x-ui.field name="reason" label="เหตุผลที่ถอยขั้น" type="textarea" rows="3" req max="500" ph="เช่น ลูกค้าขอเปลี่ยนขอบเขตงาน" />@if ($d->stage >= 6)<div class="ux-note t-warning wide"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i><span class="grow">เลขอ้างอิงและวันที่ของขั้นที่ถอยออกจะถูกล้าง ยังดูได้ในประวัติขั้น</span></div>@endif</div></section>@endif
        @foreach ($need as $i)<section class="ux-sec"><h2><span class="no">{{ $i }}</span>{{ $S[$i][0] }}</h2><div class="ux-fields">
            @switch($i)
                @case(2)
                    @if ($calls->isEmpty())<div class="ux-note t-warning wide"><i class="bi bi-telephone" aria-hidden="true"></i><span class="grow">ยังไม่มีสายที่ได้คุยกับลูกค้า บันทึกการโทรก่อน</span><a class="btn btn-sm btn-light" href="{{ route('calls.create', $l) }}">บันทึกการโทร</a></div>
                    @else<x-ui.field name="call_id" label="สายที่ลูกค้าบอกว่าสนใจ" type="select" :opts="$calls->mapWithKeys(fn ($c) => [$c->id => $D::date($c->called_at, 'time').' '.($c->contact_name ?? '').($c->note ? ': '.\Illuminate\Support\Str::limit($c->note, 70) : '')])->all()" ph="เลือก" req="เลือกสาย" wide /><x-ui.field name="agree" label="ลูกค้ายอมให้คุยต่อเรื่องอะไร" max="500" wide />@endif
                    @break
                @case(3)
                    @if ($miss)<div class="ux-note t-warning wide"><i class="bi bi-clipboard-check" aria-hidden="true"></i><span class="grow"><b>ลูกค้ายังไม่ยืนยัน:</b> {{ implode(' และ ', $miss) }} กรอกที่ตารางความพร้อมก่อน</span><a class="btn btn-sm btn-light" href="{{ route('deals.show', $d) }}#ready">ไปที่ความพร้อม</a></div>
                    @else<div class="ux-note t-success wide"><i class="bi bi-check-circle" aria-hidden="true"></i><span class="grow">ลูกค้ายืนยันปัญหาและผู้เกี่ยวข้องแล้ว</span></div>@endif
                    @break
                @case(4)
                    <x-ui.field name="offer_on" label="วันที่ส่งข้อเสนอ" type="date" req :max="$t" /><x-ui.field name="offer_docs" label="เอกสารที่ส่ง" req max="500" wide ph="เช่น ใบเสนอราคา QT-0012 และเอกสารขอบเขตงาน" />
                    @break
                @case(5)
                    <x-ui.field name="agree_by" label="ผู้ตัดสินใจที่ตอบตกลง" req max="160" :value="$who" /><x-ui.field name="agree_on" label="วันที่ตกลง" type="date" req :max="$t" /><x-ui.field name="agree_via" label="ช่องทาง" type="select" :opts="\App\Models\Contact::VIA" req ph="เลือก" />
                    @break
                @case(6)
                    <x-ui.field name="close_ref" label="เลขใบสั่งซื้อหรือสัญญา" req max="120" en ph="เช่น PO-2569-0118" /><x-ui.field name="closed_on" label="วันที่ยืนยัน" type="date" req :max="$t" />
                    @break
                @default
                    <x-ui.field name="delivered_on" label="วันส่งมอบจริง" type="date" req :max="$t" /><x-ui.field name="received_by" label="ผู้รับมอบ" req max="160" />
            @endswitch
        </div></section>@endforeach
        @unless ($stuck || (in_array(2, $need, true) && $calls->isEmpty()))<div class="ux-hide-m mt-3"><button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-check-lg" aria-hidden="true"></i>{{ $back ? 'ถอยขั้น' : 'ย้ายขั้น' }}</button></div>@endunless
    </div>
    @unless ($stuck || (in_array(2, $need, true) && $calls->isEmpty()))<div class="ux-dock"><div><small>{{ $S[$to][0] }}</small></div><button type="submit" class="btn btn-primary">{{ $back ? 'ถอยขั้น' : 'ย้ายขั้น' }}</button></div>@endunless
</form>
@endsection
@push('scripts')<script src="{{ asset('js/dealone.js') }}?v={{ @filemtime(public_path('js/dealone.js')) }}"></script>@endpush
