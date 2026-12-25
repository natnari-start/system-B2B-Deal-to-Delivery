@extends('layouts.admin')

@section('title', 'บันทึกการโทร')

@section('content')
@php $ui = \App\Support\Ui\Ui::class; $R = \App\Models\Call::RESULTS; $filters = [['name' => 'result', 'label' => 'ผลการโทร', 'opts' => collect($R)->map(fn ($r) => $r[0])->all()], ['name' => 'by', 'label' => 'คนโทร', 'opts' => $people], ['name' => 'from', 'label' => 'ตั้งแต่วันที่', 'type' => 'date'], ['name' => 'void', 'label' => 'รายการ', 'all' => 'ที่ใช้อยู่', 'opts' => ['1' => 'ที่ยกเลิกแล้ว']]]; @endphp
<x-ui.head title="บันทึกการโทร" icon="telephone" sub="ทุกสายของทีม ใครโทร คุยอะไร และต้องทำอะไรต่อ"><a class="btn btn-primary ux-hide-m" href="{{ route('calls.pick') }}"><i class="bi bi-telephone-plus" aria-hidden="true"></i>บันทึกการโทร</a></x-ui.head>
<x-ui.list key="calls" unit="สาย" side>
    <x-slot:kpis><x-ui.kpis :items="[['label' => 'โทรวันนี้', 'num' => $n['today'], 'unit' => 'สาย', 'icon' => 'telephone', 'lead' => true], ['label' => 'สัปดาห์นี้', 'num' => $n['week'], 'icon' => 'calendar-week', 'tint' => 'info'], ['label' => 'ได้คุยสัปดาห์นี้', 'num' => $n['talked'], 'icon' => 'chat-dots', 'tint' => 'success'], ['label' => 'ถึงวันติดตาม', 'num' => $n['due'], 'icon' => 'calendar-check', 'tint' => 'warning', 'url' => route('leads.index', ['k' => 'follow'])]]" /></x-slot:kpis>
    <x-slot:filter><x-ui.filter ph="ค้นหาบริษัท ผู้ติดต่อ หรือสิ่งที่คุย" :fields="$filters" :cols="false" /></x-slot:filter>
    <x-slot:views><x-ui.views :items="[['label' => 'ทั้งหมด', 'q' => ''], ['label' => 'ของฉัน', 'q' => 'by='.$me], ['label' => 'ให้โทรกลับ', 'q' => 'result=callback']]" /></x-slot:views>
    <x-slot:chips><x-ui.chips :fields="$filters" /></x-slot:chips>
    <div class="ui-table-wrap">
        @if ($rows->isEmpty())<x-ui.empty icon="telephone" :title="request()->query() ? 'ไม่พบสายที่ค้นหา' : 'ยังไม่มีบันทึกการโทร'" text="วางสายแล้วจดทันที จะได้ไม่ลืมว่ารับปากอะไรไว้"><a class="btn btn-primary" href="{{ route('calls.pick') }}">บันทึกการโทร</a></x-ui.empty>
        @else
            <div class="table-responsive"><table class="table ui-table ux-rows">
                <thead><tr><th>บริษัท</th><th>ผล</th><th>สินค้าที่คุย</th><th>คนโทร</th><th class="text-end">เวลา</th></tr></thead>
                <tbody>@foreach ($rows as $c)<tr data-id="{{ $c->id }}" data-panel="{{ route('calls.panel', $c) }}" tabindex="0">
                    <td data-m="lead"><div class="t-cell"><x-ui.av :name="$c->lead->company" /><div class="min-w-0"><b class="t-main">{{ $c->lead->company }}</b><span class="t-sub">{{ $c->contact_name ?? 'ไม่ระบุผู้ติดต่อ' }}</span></div></div></td>
                    <td data-m="tag"><x-ui.pill :tone="$R[$c->result][1]" :icon="$R[$c->result][2]">{{ $R[$c->result][0] }}</x-ui.pill></td><td>{{ $c->products->pluck('name')->unique()->take(2)->implode(', ') ?: '-' }}{{ $c->products->count() > 2 ? ' และอีก '.($c->products->count() - 2) : '' }}</td><td>{{ $c->user?->name ?? '-' }}</td><td class="text-end" data-m="end">{{ $ui::date($c->called_at, 'time') }}</td></tr>@endforeach</tbody>
            </table></div><x-ui.pager :page="$rows" unit="สาย" />
        @endif
    </div>
</x-ui.list>
<x-ui.fab label="บันทึกการโทร" icon="telephone-plus" :href="route('calls.pick')" />
<x-ui.modal id="callVoid" title="ยกเลิกบันทึกสาย" action="#" ok="ยกเลิกสายนี้"><x-ui.field name="note" id="cv_n" label="เหตุผล" req max="300" wide ph="เช่น บันทึกผิดบริษัท" hint="ความต้องการที่ยืนยันจากสายนี้จะเลิกนับด้วย" /></x-ui.modal>
@endsection
