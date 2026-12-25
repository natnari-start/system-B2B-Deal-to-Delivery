@extends('layouts.admin')

@section('title', 'รายชื่อห้ามติดต่อ')

@section('content')
@php $ui = \App\Support\Ui\Ui::class; $R = \App\Models\DncEvent::REASONS; $filters = [['name' => 'reason', 'label' => 'เหตุผล', 'opts' => $R], ['name' => 'state', 'label' => 'สถานะ', 'all' => 'ห้ามอยู่', 'opts' => ['lifted' => 'ยกเลิกแล้ว', 'all' => 'ทั้งสองแบบ']]]; @endphp
<x-ui.head title="รายชื่อห้ามติดต่อ" icon="slash-circle" sub="เบอร์และอีเมลในรายชื่อนี้โทรหรือส่งไม่ได้ และเพิ่มกลับเข้าระบบไม่ได้"><button type="button" class="btn btn-primary ux-hide-m" data-ux-form="#dncAdd"><i class="bi bi-plus-lg" aria-hidden="true"></i>เพิ่มรายชื่อ</button></x-ui.head>
<x-ui.list key="dnc" unit="รายการ" side>
    <x-slot:kpis><x-ui.kpis :items="[['label' => 'ห้ามติดต่ออยู่', 'num' => $n, 'unit' => 'รายการ', 'icon' => 'slash-circle', 'lead' => true], ['label' => 'ตั้งใน 30 วัน', 'num' => $month, 'icon' => 'calendar-week', 'tint' => 'warning'], ['label' => 'ยกเลิกแล้ว', 'num' => $lifted, 'icon' => 'arrow-counterclockwise', 'tint' => 'info']]" /></x-slot:kpis>
    <x-slot:filter><x-ui.filter ph="ค้นหาชื่อคนหรือบริษัท" :fields="$filters" :cols="false" /></x-slot:filter>
    <x-slot:chips><x-ui.chips :fields="$filters" /></x-slot:chips>
    <div class="ui-table-wrap">
        @if ($rows->isEmpty())<x-ui.empty icon="slash-circle" :title="$n || $lifted ? 'ไม่พบรายการ' : 'ยังไม่มีใครขอไม่ให้ติดต่อ'" text="ตั้งได้จากหน้าลีด หรือกดเพิ่มรายชื่อเมื่อคนที่แจ้งมายังไม่มีในระบบ" />
        @else
            <div class="table-responsive"><table class="table ui-table ux-rows">
                <thead><tr><th>ใคร</th><th>เหตุผล</th><th>ตั้งโดย</th><th>สถานะ</th></tr></thead>
                <tbody>@foreach ($rows as $e)<tr data-id="{{ $e->id }}" data-panel="{{ route('dnc.panel', $e) }}" tabindex="0"><td data-m="lead"><div class="t-cell"><x-ui.av :name="$e->label" /><div class="min-w-0"><b class="t-main">{{ $e->label }}</b><span class="t-sub">{{ ['lead' => 'ทั้งบริษัท', 'contact' => 'เฉพาะคนนี้', 'manual' => 'แจ้งเข้ามาเอง'][$e->scope] }} · {{ $ui::date($e->created_at) }}</span></div></div></td><td>{{ $R[$e->reason] }}</td><td>{{ $e->created_name ?? '-' }}</td><td data-m="tag">@if ($e->lifted_at)<x-ui.pill tone="muted" icon="arrow-counterclockwise">ยกเลิกแล้ว</x-ui.pill>@else<x-ui.pill tone="danger" icon="slash-circle">ห้ามติดต่อ</x-ui.pill>@endif</td></tr>@endforeach</tbody>
            </table></div>
            <x-ui.pager :page="$rows" unit="รายการ" />
        @endif
    </div>
</x-ui.list>
<x-ui.fab label="เพิ่มรายชื่อ" form="#dncAdd" />
<x-ui.modal id="dncAdd" title="เพิ่มรายชื่อห้ามติดต่อ" :action="route('dnc.store')" ok="ตั้งห้ามติดต่อ" icon="slash-circle"><x-ui.field name="label" id="da_l" label="ชื่อคนหรือบริษัท" req max="160" wide /><x-ui.field name="phone" id="da_p" label="เบอร์โทร" max="30" /><x-ui.field name="email" id="da_e" label="อีเมล" type="email" max="120" />@include('dnc.fields')</x-ui.modal>
@can(\App\Support\Permissions::MANAGE)<x-ui.modal id="liftForm" title="ยกเลิกห้ามติดต่อ" action="#" method="PUT" ok="ยกเลิกห้ามติดต่อ">@include('dnc.lift')</x-ui.modal>@endcan
@endsection
