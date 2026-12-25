@extends('layouts.admin')

@section('title', 'คำขอจากหน้าเว็บ')

@section('content')
@php $D = \App\Support\Ui\Ui::class; @endphp
<x-ui.head title="คำขอจากหน้าเว็บ" icon="globe2" :sub="$manage ? 'ลูกค้าที่กรอกฟอร์มเข้ามาเอง ทุกคนในทีม' : 'ลูกค้าที่กรอกฟอร์มเข้ามาเอง เฉพาะลีดที่คุณดูแล'">@if ($on)<a class="btn btn-light" href="{{ route('shop.index') }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>เปิดหน้าเว็บ</a>@endif</x-ui.head>
<x-ui.list key="web" unit="คำขอ">
    <x-slot:kpis><x-ui.kpis :items="[['label' => 'รอติดต่อกลับ', 'num' => $n['wait'], 'unit' => 'ราย', 'icon' => 'hourglass-split', 'lead' => true, 'key' => 'wait'], ['label' => 'ส่งมาใน 30 วัน', 'num' => $n['month'], 'unit' => 'ครั้ง', 'icon' => 'envelope-arrow-down', 'tint' => 'success'], ['label' => 'เปิดดูสินค้า 30 วัน', 'num' => $n['views'], 'unit' => 'ครั้ง', 'icon' => 'eye', 'tint' => 'info'], ['label' => 'เคยขอไม่ให้ติดต่อ', 'num' => $n['block'], 'unit' => 'ราย', 'icon' => 'slash-circle', 'tint' => 'danger', 'key' => 'block', 'visible' => $n['block'] > 0]]" /></x-slot:kpis>
    <x-slot:filter><x-ui.filter ph="ค้นหาบริษัท ชื่อ สินค้า หรือข้อความ" :fields="[]" :cols="false" /></x-slot:filter>
    <div class="ui-row c-8-4 dl-top"><div class="ui-card min-w-0">
        @forelse ($rows as $q)@include('web.row')@empty<x-ui.empty icon="globe2" :title="request()->query() ? 'ไม่พบคำขอ' : 'ยังไม่มีคนส่งฟอร์ม'" :text="$on ? 'คำขอจากหน้าเว็บจะขึ้นที่นี่และแจ้งที่กระดิ่ง' : 'หน้าเว็บของพื้นที่นี้ยังไม่เปิด เจ้าของระบบเปิดได้ที่หน้าตั้งค่า'" />@endforelse
        @if ($rows->hasPages())<x-ui.pager :page="$rows" unit="คำขอ" />@endif
    </div>
    <x-ui.card title="สินค้าที่คนดู 30 วัน" icon="eye">@forelse ($top as $p)<div class="dl-gl"><span class="l">{{ $p->name }}</span><b>{{ number_format($p->v) }} ดู · {{ number_format($p->a) }} ขอ</b></div>@empty<p class="text-muted mb-0">ยังไม่มีคนเปิดดู</p>@endforelse</x-ui.card></div>
</x-ui.list>
@endsection
