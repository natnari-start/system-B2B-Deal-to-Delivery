@extends('layouts.admin')

@section('title', 'บริษัทเจ้าของ')

@section('content')
@php $ui = \App\Support\Ui\Ui::class; $edit = Gate::allows(\App\Support\Permissions::CATALOG); @endphp
<x-ui.head title="บริษัทเจ้าของ" icon="shop" sub="บริษัทที่เป็นเจ้าของสินค้าที่เราขาย คนละเรื่องกับบริษัทลูกค้าในทะเบียนลีด">
    @if ($edit)<button type="button" class="btn btn-primary ux-hide-m" data-ux-form="#vendorForm"><i class="bi bi-plus-lg" aria-hidden="true"></i>เพิ่มบริษัทเจ้าของ</button>@endif
</x-ui.head>
@if ($rows->isEmpty())
    <x-ui.card><x-ui.empty icon="shop" title="ยังไม่มีบริษัทเจ้าของ" text="ขายของบริษัทตัวเองก็เพิ่มชื่อบริษัทเราเป็นรายแรก">@if ($edit)<button type="button" class="btn btn-primary" data-ux-form="#vendorForm">เพิ่มบริษัทเจ้าของ</button>@endif</x-ui.empty></x-ui.card>
@else
    <div class="dl-prep">@foreach ($rows as $v)
        <x-ui.card>
            <div class="dl-prep-h"><x-ui.av :name="$v->name" class="lg" /><span class="min-w-0 flex-grow-1"><b class="t-main">{{ $v->name }}</b><small>เปิดขาย {{ $v->live_count }} จาก {{ $v->products_count }} รายการ</small></span>@unless ($v->is_active)<x-ui.pill tone="muted" icon="pause-circle">ปิดอยู่</x-ui.pill>@endunless</div>
            @if ($v->about)<p class="dl-pre mt-3 mb-0">{{ $v->about }}</p>@endif
            <div class="d-flex flex-wrap gap-2 mt-3"><a class="btn btn-sm btn-soft" href="{{ route('catalog.index', ['vendor' => $v->id]) }}">ดูสินค้า</a>
                @if ($edit)<button type="button" class="btn btn-sm btn-light" data-ux-form="#vendorForm" data-title="แก้ไขบริษัทเจ้าของ" data-action="{{ route('catalog.vendors.update', $v) }}" data-method="PUT" data-values="{{ $ui::json($v->only(['name', 'about', 'is_active'])) }}">แก้ไข</button>@unless ($v->products_count)<button type="button" class="btn btn-sm btn-light" data-ux-post="{{ route('catalog.vendors.destroy', $v) }}" data-method="DELETE" data-ask="ลบ {{ $v->name }} ถาวรใช่ไหม">ลบ</button>@endunless @endif</div>
        </x-ui.card>
    @endforeach</div>
@endif
@if ($edit)
<x-ui.fab label="เพิ่มบริษัทเจ้าของ" form="#vendorForm" />
<x-ui.modal id="vendorForm" title="เพิ่มบริษัทเจ้าของ" :action="route('catalog.vendors.store')">
    <x-ui.field name="name" id="vd_n" label="ชื่อบริษัท" req max="160" wide />
    <x-ui.field name="about" id="vd_a" label="รายละเอียด" type="textarea" rows="3" max="500" />
    <x-ui.field name="is_active" id="vd_s" label="ใช้งานอยู่" type="switch" value="1" hint="ปิดแล้วสินค้าทั้งหมดของบริษัทนี้หยุดขาย" />
</x-ui.modal>
@endif
@endsection
