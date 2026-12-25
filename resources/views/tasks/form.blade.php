@extends('layouts.admin')

@section('title', 'เพิ่มงาน')
@section('page-title', 'เพิ่มงาน')
@section('no-page-head', '1')

@section('content')
@php
    $T = \App\Models\Activity::TYPES; $off = $lead?->dnc_at; $allow = $off && ! $lead->contract_ok ? ['internal'] : ($off ? ['internal', 'pay', 'deliver'] : array_keys($T));
    $see = Gate::allows(\App\Support\Permissions::LEADS); $allow = $see ? $allow : ['internal']; $type = in_array($type, $allow, true) ? $type : 'internal';
    $talk = implode('|', \App\Models\Activity::contactTypes());
@endphp
<x-ui.head title="เพิ่มงาน" icon="calendar-plus" :sub="$deal ? $deal->name : ($lead?->company ?? 'นัดหรืองานที่ต้องทำ')"><a class="btn btn-light" href="{{ $deal ? route('deals.show', $deal) : ($lead ? route('leads.show', $lead) : route('tasks.index')) }}">ยกเลิก</a></x-ui.head>
@if ($off)<div class="ux-note t-danger"><i class="bi bi-slash-circle" aria-hidden="true"></i><span class="grow"><b>ห้ามติดต่อรายนี้</b> {{ $lead->contract_ok ? 'นัดได้เฉพาะเรื่องชำระเงินและส่งมอบ' : 'เพิ่มได้เฉพาะงานภายใน' }}</span></div>@endif
<form method="POST" action="{{ route('tasks.store') }}" class="ux-form is-plain" novalidate>
    @csrf
    <div class="ui-card"><div class="ux-fields">
        <x-ui.field name="type" label="ชนิดงาน" type="opts" :opts="collect($T)->only($allow)->map(fn ($t, $k) => ['value' => $k, 'label' => $t[0], 'icon' => $t[1]])->values()->all()" :value="$type" />
        <x-ui.field name="title" label="ชื่องาน" req max="300" wide ph="เช่น ส่งใบราคาฉบับแก้ให้คุณนภา" />
        <x-ui.field name="on" label="วันที่" type="date" req :value="$d" :min="today()->toDateString()" />
        <x-ui.field name="time" label="เวลา" en max="5" ph="เช่น 14:30 ว่าง = ทั้งวัน" />
        @if ($lead)<input type="hidden" name="lead_id" value="{{ $lead->id }}">@elseif ($see)<x-ui.field name="lead_id" label="บริษัท" type="combo" :opts="$leads" ph="ไม่ผูกกับบริษัท" hint="งานที่ต้องคุยกับลูกค้าต้องเลือก" />@endif
        @if ($deal)<input type="hidden" name="deal_id" value="{{ $deal->id }}">@elseif ($see)<x-ui.field name="deal_id" label="ดีล" type="combo" :opts="$lead ? $lead->deals()->where('status', '<>', 'lost')->pluck('name', 'id')->all() : $deals" ph="ไม่ผูกกับดีล" hint="ชำระเงิน ปิดการขาย และส่งมอบต้องเลือก" />@endif
        <x-ui.field name="assignee_id" label="ผู้รับผิดชอบ" type="select" :opts="$people" :value="auth()->id()" req />
        <x-ui.field name="kind" label="ใครกำหนดวันนี้" type="opts" :opts="\App\Models\Call::followKinds()" value="team" data-when="type={{ $talk }}" />
        <x-ui.field name="note" label="รายละเอียดเพิ่ม" type="textarea" rows="3" max="3000" />
    </div><div class="ux-hide-m mt-3"><button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-check-lg" aria-hidden="true"></i>บันทึก</button></div></div>
    <div class="ux-dock"><div><small>{{ $lead?->company ?? 'งานใหม่' }}</small></div><button type="submit" class="btn btn-primary">บันทึก</button></div>
</form>
@endsection
@push('scripts')<script src="{{ asset('js/dealone.js') }}?v={{ @filemtime(public_path('js/dealone.js')) }}"></script>@endpush
