@extends('layouts.admin')

@section('title', $s->title)
@section('page-title', $l->company)
@section('no-page-head', '1')

@section('content')
@php $ui = \App\Support\Ui\Ui::class; $draft = $s->status === 'draft'; @endphp
<x-ui.head :title="$s->title" :icon="\App\Models\Source::KINDS[$s->kind][1]" :sub="'แหล่งข้อมูลของ '.$l->company"><a class="btn btn-light" href="{{ route('leads.show', $l) }}#evidence"><i class="bi bi-arrow-left" aria-hidden="true"></i>กลับไปที่ลีด</a></x-ui.head>
<div class="ui-row c-8-4">
    <div class="min-w-0 d-grid gap-3 align-content-start">
        <x-ui.card title="ข้อความ" icon="file-text">
            <x-slot:more><x-ui.pill map="source" :status="$s->status" /></x-slot:more>
            @if ($draft && $can)
                <form method="POST" action="{{ route('sources.update', $s) }}" class="ux-form is-plain" novalidate>
                    @csrf @method('PUT')
                    <div class="ux-fields">@include('leads.source-fields')</div>
                    <div class="dl-acts mt-3"><button type="submit" class="btn btn-primary" formaction="{{ route('sources.approve', $s) }}"><i class="bi bi-check-lg" aria-hidden="true"></i>อนุมัติแหล่งนี้</button><button type="submit" class="btn btn-soft">บันทึกร่าง</button><button type="button" class="btn btn-light" data-ux-post="{{ route('sources.drop', $s) }}" data-ask="ลบร่างนี้ใช่ไหม">ลบร่าง</button></div>
                </form>
            @elseif ($s->body)<p class="dl-pre mb-0">{{ $s->body }}</p>@else<p class="text-muted mb-0">ไม่มีข้อความ ดูจากลิงก์หรือไฟล์</p>@endif
        </x-ui.card>
        @if ($s->status !== 'draft')
        <x-ui.card title="หลักฐานจากแหล่งนี้" icon="patch-check">
            @if ($can && $s->status === 'ok')<x-slot:more><button type="button" class="btn btn-sm btn-soft" data-ux-form="#factForm"><i class="bi bi-plus-lg" aria-hidden="true"></i>เพิ่มหลักฐาน</button></x-slot:more> @endif
            @forelse ($facts as $f)@include('leads.fact', ['can' => false, 'old' => ! $f->isLive()])@empty<x-ui.empty icon="patch-check" title="ยังไม่ได้หยิบข้อความไหนมาใช้" text="เลือกเรื่องสำคัญทีละเรื่องมาเก็บเป็นหลักฐาน" />@endforelse
        </x-ui.card>
        @endif
    </div>
    <div class="min-w-0 d-grid gap-3 align-content-start">
        <x-ui.card title="รายละเอียด" icon="info-circle">
            <ul class="ui-kv mb-0"><li><span>ลิงก์</span><b class="text-break">@if ($s->url)<a href="{{ $s->url }}" target="_blank" rel="noopener noreferrer">{{ \Illuminate\Support\Str::limit($s->url, 60) }}</a>@else-@endif</b></li><li><span>เปิดดูเมื่อ</span><b>{{ $ui::date($s->seen_on) }}</b></li>@if ($s->file_path)<li><span>ไฟล์</span><b class="text-break"><a href="{{ route('sources.file', $s) }}" download>{{ $s->file_name }}</a></b></li>@endif @if ($s->decided_at)<li><span>{{ $s->status === 'ok' ? 'อนุมัติโดย' : 'เลิกใช้โดย' }}</span><b>{{ $s->decider?->name ?? '-' }} {{ $ui::date($s->decided_at) }}</b></li>@endif @if ($s->decided_note)<li><span>เหตุผล</span><b>{{ $s->decided_note }}</b></li>@endif</ul>
            @if ($can && $s->status === 'ok')<button type="button" class="btn btn-light w-100 mt-3" data-ux-form="#endForm" data-action="{{ route('sources.drop', $s) }}">เลิกใช้แหล่งนี้</button>@endif
        </x-ui.card>
        @if ($draft)<x-ui.card title="ก่อนอนุมัติ" icon="list-check"><ul class="dl-qs"><li><i class="bi bi-check2" aria-hidden="true"></i>เป็นเว็บหรือเอกสารของบริษัทนี้จริง</li><li><i class="bi bi-check2" aria-hidden="true"></i>ตัดเมนู โฆษณา และส่วนที่ไม่ใช้ออกแล้ว</li><li><i class="bi bi-check2" aria-hidden="true"></i>อนุมัติแล้วแก้ไขไม่ได้ ต้องเพิ่มแหล่งใหม่</li></ul></x-ui.card>@endif
    </div>
</div>
@if ($can && $s->status === 'ok')
<x-ui.modal id="factForm" title="เพิ่มหลักฐาน" :action="route('facts.store', $l)"><input type="hidden" name="kind" value="source"><input type="hidden" name="source_id" value="{{ $s->id }}"><x-ui.field name="text" id="fa_t" label="รู้อะไรจากแหล่งนี้" type="textarea" rows="4" req max="2000" hint="เรื่องละ 1 ชิ้น" /></x-ui.modal>
<x-ui.modal id="endForm" title="เลิกใช้แหล่งนี้" action="#" ok="เลิกใช้"><x-ui.field name="note" id="en_n" label="เหตุผล" req max="300" wide ph="เช่น เว็บเก่า ข้อมูลไม่ตรงแล้ว" /></x-ui.modal>
@endif
@endsection
