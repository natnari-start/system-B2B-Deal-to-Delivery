@extends('layouts.admin')

@section('title', 'ผลการนำเสนอ')

@section('content')
@php $ui = \App\Support\Ui\Ui::class; $I = \App\Models\Call::INTEREST; $ic = ['high' => 'emoji-laughing', 'some' => 'emoji-smile', 'low' => 'emoji-neutral', 'none' => 'emoji-frown', 'unasked' => 'question-circle']; $filters = array_values(array_filter([['name' => 'vendor', 'label' => 'บริษัทเจ้าของ', 'opts' => $vendors], ['name' => 'by', 'label' => 'คนโทร', 'opts' => $people]], fn ($f) => $f['opts'])); @endphp
<x-ui.head title="ผลการนำเสนอ" icon="emoji-smile" sub="สินค้าที่คุยในแต่ละสาย และลูกค้าสนใจแค่ไหน" />
<x-ui.list key="pitch" unit="รายการ" side>
    <x-slot:kpis><x-ui.kpis :items="collect($I)->map(fn ($x, $k) => ['label' => $x[0], 'num' => (int) ($n[$k] ?? 0), 'unit' => 'ครั้ง', 'icon' => $ic[$k], 'tint' => $x[1] === 'muted' ? 'primary' : $x[1], 'key' => $k])->values()->all()" /></x-slot:kpis>
    <x-slot:filter><x-ui.filter ph="ค้นหาลูกค้า ผู้ติดต่อ หรือสินค้า" :fields="$filters" :cols="false" /></x-slot:filter>
    <x-slot:chips><x-ui.chips :fields="$filters" /></x-slot:chips>
    <div class="ui-table-wrap">
        @if ($rows->isEmpty())<x-ui.empty icon="emoji-smile" title="ยังไม่มีผลการนำเสนอ" text="ตอนบันทึกการโทร เลือกสินค้าที่คุยและความสนใจ แล้วจะมารวมที่นี่" />
        @else
            <div class="table-responsive"><table class="table ui-table ux-rows">
                <thead><tr><th>สินค้า</th><th>ลูกค้า</th><th>ความสนใจ</th><th>คนโทร</th><th class="text-end">วันที่</th></tr></thead>
                <tbody>@foreach ($rows as $r)<tr data-id="{{ $r->id }}" data-panel="{{ route('calls.panel', $r->call_id) }}" tabindex="0"><td data-m="lead"><div class="min-w-0"><b class="t-main">{{ $r->product }}</b><span class="t-sub">{{ $r->vendor }}</span><span class="t-sub d-md-none">{{ $r->company }}</span></div></td><td><span class="t-main">{{ $r->company }}</span><span class="t-sub">{{ $r->contact_name }}</span></td><td data-m="tag"><x-ui.pill :tone="$I[$r->interest][1]">{{ $I[$r->interest][0] }}</x-ui.pill></td><td>{{ $r->by ?? '-' }}</td><td class="text-end" data-m="end">{{ $ui::date($r->called_at) }}</td></tr>@endforeach</tbody>
            </table></div><x-ui.pager :page="$rows" unit="รายการ" />
        @endif
    </div>
</x-ui.list>
<x-ui.modal id="callVoid" title="ยกเลิกบันทึกสาย" action="#" ok="ยกเลิกสายนี้"><x-ui.field name="note" id="cv_n" label="เหตุผล" req max="300" wide /></x-ui.modal>
@endsection
