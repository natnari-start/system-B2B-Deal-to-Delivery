@extends('layouts.admin')

@section('title', 'สินค้าและบริการ')

@section('content')
@php $edit = Gate::allows(\App\Support\Permissions::CATALOG); @endphp
<x-ui.head title="สินค้าและบริการ" icon="box-seam" sub="ของที่ทีมนี้ขายได้ เลือกไปใส่ในลีดก่อนโทร">
    @if ($edit && $spaces)<button type="button" class="btn btn-light" data-ux-form="#copyForm"><i class="bi bi-copy" aria-hidden="true"></i>คัดลอกจากพื้นที่อื่น</button>@endif
    @if ($edit && $vendors->isNotEmpty())<button type="button" class="btn btn-primary ux-hide-m" data-ux-form="#productForm"><i class="bi bi-plus-lg" aria-hidden="true"></i>เพิ่มสินค้า</button>@endif
</x-ui.head>
<x-ui.list key="catalog" unit="รายการ" side>
    <x-slot:kpis><x-ui.kpis :items="[
        ['label' => 'สินค้าทั้งหมด', 'num' => $total, 'unit' => 'รายการ', 'icon' => 'box-seam', 'lead' => true],
        ['label' => 'เปิดขาย', 'num' => $live, 'icon' => 'check-circle', 'tint' => 'success'],
        ['label' => 'บริษัทเจ้าของ', 'num' => $vendors->count(), 'icon' => 'shop', 'tint' => 'info', 'url' => route('catalog.vendors')],
    ]" /></x-slot:kpis>
    <x-slot:filter><x-ui.filter ph="ค้นหาชื่อสินค้า บริษัท หรือใช้แก้ปัญหาอะไร" :fields="$filters" :cols="false" /></x-slot:filter>
    <x-slot:chips><x-ui.chips :fields="$filters" /></x-slot:chips>
    <div class="ui-table-wrap">
        @if ($rows->isEmpty())
            <x-ui.empty icon="box-seam" :title="$total ? 'ไม่พบสินค้าที่ค้นหา' : 'ยังไม่มีสินค้า'" :text="$total ? 'ลองใช้คำอื่น หรือเอาตัวกรองออก' : ($edit ? 'เพิ่มบริษัทเจ้าของก่อน แล้วเพิ่มสินค้าของบริษัทนั้น' : 'ผู้จัดการทีมเป็นคนเพิ่มสินค้า')">
                @if ($total)<a class="btn btn-soft" href="{{ route('catalog.index') }}">ล้างตัวกรอง</a>@elseif ($edit && $vendors->isEmpty())<a class="btn btn-primary" href="{{ route('catalog.vendors', ['open' => 'vendorForm']) }}">เพิ่มบริษัทเจ้าของ</a>@elseif ($edit)<button type="button" class="btn btn-primary" data-ux-form="#productForm">เพิ่มสินค้า</button>@endif
            </x-ui.empty>
        @else
            <div class="table-responsive"><table class="table ui-table ux-rows">
                <thead><tr><th>สินค้า</th><th>บริษัทเจ้าของ</th><th>ราคา</th><th class="text-end">ใช้ในลีด</th><th>สถานะ</th></tr></thead>
                <tbody>@foreach ($rows as $p)
                    <tr data-id="{{ $p->id }}" data-panel="{{ route('catalog.panel', $p) }}" tabindex="0">
                        <td data-m="lead"><div class="t-cell"><span class="ti tint-primary"><i class="bi bi-box-seam" aria-hidden="true"></i></span><div class="min-w-0"><b class="t-main" title="{{ $p->name }}">{{ $p->name }}</b><span class="t-sub">{{ $p->category?->name ?? 'ไม่ระบุหมวด' }}</span><span class="t-sub d-md-none">{{ $p->vendor->name }}</span></div></div></td>
                        <td>{{ $p->vendor->name }}</td><td>{{ $p->price_text ?: '-' }}</td><td class="text-end num">{{ $p->leads_count }}</td>
                        <td data-m="tag">@if ($p->is_active && $p->vendor->is_active)<x-ui.pill tone="success" icon="check-circle">เปิดขาย</x-ui.pill>@else<x-ui.pill tone="muted" icon="pause-circle">ปิดอยู่</x-ui.pill>@endif</td>
                    </tr>@endforeach</tbody>
            </table></div>
            <x-ui.pager :page="$rows" unit="รายการ" :sizes="[20, 50, 100]" />
        @endif
    </div>
</x-ui.list>
@if ($edit && $vendors->isNotEmpty())
<x-ui.fab label="เพิ่มสินค้า" form="#productForm" />
<x-ui.modal id="productForm" title="เพิ่มสินค้า" :action="route('catalog.store')" size="lg">
    <x-ui.field name="name" id="pr_n" label="ชื่อสินค้าหรือบริการ" req max="160" />
    <x-ui.field name="vendor_id" id="pr_v" label="บริษัทเจ้าของ" type="select" :opts="$vendors->pluck('name', 'id')->all()" ph="เลือกบริษัท" req="เลือกบริษัทเจ้าของ" />
    @include('partials.pick', ['name' => 'category', 'id' => 'pr_c', 'label' => 'หมวด', 'opts' => $cats, 'ph' => 'เลือก หรือพิมพ์ชื่อใหม่'])
    <x-ui.field name="price_text" id="pr_b" label="ราคาที่บอกลูกค้าได้" max="120" ph="เช่น เริ่มต้นเดือนละ 1,500 บาท" />
    <x-ui.field name="detail" id="pr_d" label="ทำอะไรได้" type="textarea" rows="3" max="3000" />
    <x-ui.field name="fit" id="pr_f" label="เหมาะกับใคร" type="textarea" rows="2" max="2000" />
    <x-ui.field name="provider" id="pr_p" label="ผู้ให้บริการหรือผู้ผลิต" max="160" hint="กรอกเมื่อไม่ใช่บริษัทเจ้าของเอง" />
    <x-ui.field name="note" id="pr_o" label="โน้ตภายใน" type="textarea" rows="2" max="2000" hint="เช่น ส่วนลดสูงสุด หรือคนที่ต้องถาม" />
    <x-ui.field name="is_active" id="pr_a" label="เปิดขาย" type="switch" value="1" hint="ปิดแล้วเลือกใส่ลีดใหม่ไม่ได้" />
</x-ui.modal>
@endif
@if ($edit && $spaces)<x-ui.modal id="copyForm" title="คัดลอกสินค้าจากพื้นที่อื่น" :action="route('catalog.copy')" ok="คัดลอก" icon="copy"><x-ui.field name="from" id="cp_f" label="พื้นที่ต้นทาง" type="select" :opts="$spaces" ph="เลือก" req="เลือกพื้นที่ต้นทาง" wide hint="คัดลอกเฉพาะที่เปิดขาย ชื่อที่มีอยู่แล้วไม่ถูกทับ" /></x-ui.modal>@endif
@endsection
