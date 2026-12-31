@extends('layouts.admin')

@section('title', 'ทะเบียนลีด')

@section('content')
@php $P = \App\Support\Permissions::class; $manage = Gate::allows($P::MANAGE); $any = $n->total > 0; @endphp
<x-ui.head title="ทะเบียนลีด" icon="building" sub="บริษัทที่กำลังเตรียมโทรและกำลังคุยอยู่">
    @if ($manage && $holders)<button type="button" class="btn btn-light" data-ux-form="#transferForm"><i class="bi bi-arrow-left-right" aria-hidden="true"></i>โอนลีด</button>@endif
    @if ($manage)<a class="btn btn-light" href="{{ route('leads.import') }}"><i class="bi bi-file-earmark-arrow-up" aria-hidden="true"></i>นำเข้า Excel</a>@endif
    <a class="btn btn-light" href="{{ route('leads.create', ['kind' => 'person']) }}"><i class="bi bi-person-plus" aria-hidden="true"></i>เพิ่มลีดบุคคล</a>
    <a class="btn btn-primary ux-hide-m" href="{{ route('leads.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i>เพิ่มลีด</a>
</x-ui.head>
<x-ui.list key="leads" unit="ราย" side>
    <x-slot:kpis><x-ui.kpis :items="[
        ['label' => 'ลีดทั้งหมด', 'num' => (int) $n->total, 'unit' => 'ราย', 'icon' => 'building', 'lead' => true, 'key' => ''],
        ['label' => 'พร้อมโทร', 'num' => (int) $n->ok, 'icon' => 'telephone', 'tint' => 'success', 'key' => 'ready'],
        ['label' => 'ยังไม่พร้อม', 'num' => (int) $n->todo, 'icon' => 'pencil', 'tint' => 'warning', 'key' => 'todo'],
        ['label' => 'ต้องแจ้งเจ้าของข้อมูล', 'num' => $inform, 'icon' => 'envelope-paper', 'tint' => 'info', 'key' => 'inform'],
        ['label' => 'ห้ามติดต่อ', 'num' => (int) $n->dnc, 'icon' => 'slash-circle', 'tint' => 'danger', 'key' => 'dnc'],
        ['label' => 'ไม่มีผู้ดูแล', 'num' => (int) $n->free, 'icon' => 'person-slash', 'tint' => 'warning', 'key' => 'free'],
    ]" :n="3" /></x-slot:kpis>
    <x-slot:filter><x-ui.filter ph="ค้นหาชื่อบริษัทหรือบุคคล ผู้ติดต่อ เบอร์ หรือสินค้า" :fields="$filters" :excel="$manage && $any ? route('leads.export', request()->query()) : null" /></x-slot:filter>
    <x-slot:views><x-ui.views :items="[['label' => 'ทั้งหมด', 'q' => ''], ['label' => 'ของฉัน', 'q' => 'owner='.$me], ['label' => 'ของฉันที่ถึงวันติดตาม', 'q' => 'owner='.$me.'&k=follow'], ['label' => 'ของฉันที่พร้อมโทร', 'q' => 'owner='.$me.'&k=ready'], ['label' => 'เพิ่มล่าสุด', 'q' => 'sort=new&dir=desc'], ...($manage && \App\Services\Forget::months() ? [['label' => 'ใกล้ลบข้อมูล', 'q' => 'k=forget']] : [])]" /></x-slot:views>
    <x-slot:chips><x-ui.chips :fields="$filters" /></x-slot:chips>
    <div class="ui-table-wrap">
        @if ($rows->isEmpty())
            <x-ui.empty icon="building" :title="$any ? 'ไม่พบลีดที่ค้นหา' : 'ยังไม่มีลีด'" :text="$any ? 'ลองใช้คำอื่น หรือเอาตัวกรองออก' : 'เพิ่มบริษัทแรกที่อยากขาย หรือนำเข้าจาก Excel ทีเดียวหลายราย'">
                @if ($any)<a class="btn btn-soft" href="{{ route('leads.index') }}">ล้างตัวกรอง</a>@else<a class="btn btn-primary" href="{{ route('leads.create') }}">เพิ่มลีด</a>@endif
            </x-ui.empty>
        @else
            <div class="table-responsive"><table class="table ui-table ux-rows">
                <thead><tr><x-ui.th sort="company">ชื่อบริษัท / บุคคล</x-ui.th><x-ui.th>เบอร์โทรศัพท์</x-ui.th><x-ui.th>จังหวัดที่อยู่</x-ui.th><x-ui.th>สถานะ</x-ui.th><x-ui.th sort="ready">ความพร้อม</x-ui.th><x-ui.th>สินค้าที่เสนอขาย</x-ui.th><x-ui.th>คอมมิชชั่น</x-ui.th><x-ui.th col="ติดตาม" sort="follow">ติดตาม</x-ui.th><x-ui.th col="ผู้ดูแล">ผู้ดูแล</x-ui.th></tr></thead>
                <tbody>@foreach ($rows as $l)
                    @php $p = $l->products->first(); @endphp
                    <tr data-id="{{ $l->id }}" data-panel="{{ route('leads.panel', $l) }}" tabindex="0">
                        <td data-m="lead">
                            <div class="t-cell"><x-ui.av :name="$l->company" /><div class="min-w-0"><b class="t-main" title="{{ $l->company }}">{{ $l->company }}</b><span class="t-sub">{{ $l->isPerson() ? 'บุคคล' : ($l->industry?->name ?? 'ยังไม่ระบุอุตสาหกรรม') }}</span></div></div>
                            <div class="d-md-none">
                                <span class="t-sub">โทร {{ $l->phone ?: '—' }}</span>
                                <span class="t-sub">จังหวัด {{ $l->province ?: '—' }}</span>
                            </div>
                            @if ($manage)
                                <button type="button" class="btn btn-sm btn-light text-danger mt-2"
                                    data-ux-post="{{ route('leads.destroy', $l) }}" data-method="DELETE"
                                    data-ask="ลบลีด {{ $l->company }} ใช่ไหม"
                                    aria-label="ลบลีด {{ $l->company }}">
                                    <i class="bi bi-trash3" aria-hidden="true"></i>ลบลีด
                                </button>
                            @endif
                        </td>
                        <td class="text-nowrap">{{ $l->phone ?: '—' }}</td>
                        <td>{{ $l->province ?: '—' }}</td>
                        <td data-m="tag">@if ($l->dnc_at)<x-ui.pill tone="danger" icon="slash-circle">ห้ามติดต่อ</x-ui.pill>@else<x-ui.pill map="lead" :status="$l->status" />@endif</td>
                        <td data-m="end"><span class="dl-rd">@include('leads.ready')</span></td>
                        <td>@if ($p)<span class="t-main">{{ $p->name }}</span><span class="t-sub">{{ $p->vendor->name }}{{ $l->products->count() > 1 ? ' และอีก '.($l->products->count() - 1) : '' }}</span>@else<span class="text-muted">-</span>@endif</td>
                        <td>
                            @if ($l->commission_company)
                                <span class="t-main">{{ \App\Models\Lead::COMMISSION_COMPANIES[$l->commission_company] }}</span>
                                @if ($l->commission_value !== null)
                                    <span class="t-sub">{{ number_format((float) $l->commission_value, 2) }}{{ $l->commission_type === 'percent' ? '%' : ' บาท' }}</span>
                                @endif
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>@if ($l->follow_on && ! $l->dnc_at)@php $fd = (int) today()->diffInDays($l->follow_on, false); @endphp<span class="{{ $fd < 0 ? 'text-danger' : ($fd <= 1 ? 'dl-dup' : '') }}">{{ $fd < 0 ? 'เลยมา '.-$fd.' วัน' : ($fd === 0 ? 'วันนี้' : ($fd === 1 ? 'พรุ่งนี้' : \App\Support\Ui\Ui::date($l->follow_on))) }}</span>@else<span class="text-muted">-</span>@endif</td>
                        <td>@if ($l->owner){{ $l->owner->name }}@else<span class="text-danger">ไม่มีผู้ดูแล</span>@endif</td>
                    </tr>@endforeach</tbody>
            </table></div>
            <x-ui.pager :page="$rows" unit="ราย" />
        @endif
    </div>
</x-ui.list>
<x-ui.fab label="เพิ่มลีด" icon="plus-lg" :href="route('leads.create')" />
@if ($manage && $holders)
<x-ui.modal id="transferForm" title="โอนลีดทั้งชุด" :action="route('leads.transfer')" ok="โอนลีด" icon="arrow-left-right">
    <x-ui.field name="from" id="tr_f" label="ลีดของ" type="select" :opts="$holders" ph="เลือก" req="เลือกว่าโอนลีดของใคร" />
    <x-ui.field name="to" id="tr_t" label="โอนให้" type="select" :opts="$owners" ph="เลือก" req="เลือกคนรับ" />
    <x-ui.field name="scope" id="tr_s" label="ลีดที่จะโอน" type="opts" :opts="['open' => 'เฉพาะที่ยังไม่จบ', 'all' => 'ทั้งหมด']" value="open" />
</x-ui.modal>
@endif
@endsection
