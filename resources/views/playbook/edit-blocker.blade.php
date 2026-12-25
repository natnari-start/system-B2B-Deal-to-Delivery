@extends('layouts.admin')

@section('title', 'แก้แนวทาง')
@section('page-title', 'แก้แนวทาง')
@section('no-page-head', '1')

@section('content')
@php $name = \App\Models\Deal::BLOCKERS[$k]; $T = array_map(fn ($t) => $t[0], \App\Models\Activity::TYPES); @endphp
<x-ui.head :title="$name" icon="signpost" sub="แก้ในร่าง ข้อความชุดนี้เติมลงแผนเมื่อเซลส์กดใช้แนวทาง"><a class="btn btn-light" href="{{ route('playbook.draft') }}">ยกเลิก</a></x-ui.head>
@if ($theirs)<div class="ux-note t-danger"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i><span class="grow"><b>ยังไม่ได้บันทึก มีคนแก้แนวทางนี้ไปก่อน</b> ของล่าสุดคือ {{ $theirs->approach }} งานถัดไป {{ $theirs->next_step }} ตรวจแล้วกดบันทึกอีกครั้ง</span></div>@endif
<form method="POST" action="{{ route('playbook.blockers.update', $k) }}" class="ux-form is-plain" novalidate>
    @csrf @method('PUT')<input type="hidden" name="rev" value="{{ $b->rev }}">
    <div class="ui-card"><div class="ux-fields">
        <x-ui.field name="approach" label="วิธีที่จะใช้" type="textarea" rows="4" req max="3000" :value="$b->approach" />
        <x-ui.field name="questions" label="คำถามที่ใช้ได้" type="textarea" rows="5" max="2000" :value="$b->questions" hint="บรรทัดละ 1 คำถาม" />
        <x-ui.field name="next_step" label="งานถัดไป" req max="300" wide :value="$b->next_step" />
        <x-ui.field name="next_type" label="ชนิดงาน" type="select" :opts="$T" :value="$b->next_type" req />
        <x-ui.field name="days" label="ทบทวนอีกกี่วัน" type="int" unit="วัน" :value="$b->days" req max="3" />
    </div><div class="ux-hide-m mt-3"><button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-check-lg" aria-hidden="true"></i>บันทึกลงร่าง</button></div></div>
    <div class="ux-dock"><div><small>{{ $name }}</small></div><button type="submit" class="btn btn-primary">บันทึก</button></div>
</form>
@endsection
