@extends('layouts.admin')

@section('title', 'นำเข้า Excel')

@section('content')
@php $R = collect($rows ?? []); $bad = $R->filter(fn ($r) => $r['errors'])->count(); $dup = $R->filter(fn ($r) => ! $r['errors'] && $r['dup'])->count(); $ok = $R->count() - $bad - $dup; @endphp
<x-ui.head title="นำเข้าลีดจาก Excel" icon="file-earmark-arrow-up" sub="ตรวจให้ดูก่อนทุกครั้ง ยังไม่บันทึกจนกว่าจะกดยืนยัน" />
@if (! $rows)
    <div class="ui-row c-2">
        <x-ui.card title="1. ดาวน์โหลดไฟล์ตัวอย่าง" icon="file-earmark-excel">
            <p>ใส่ลีดแถวละ 1 บริษัท ต้องมีแค่ชื่อบริษัท ช่องอื่นเว้นว่างได้ ไม่ใส่อีเมลผู้ดูแลถือว่าคุณดูแลเอง</p>
            <p class="text-muted">แหล่งที่มา ใช้คำว่า {{ implode(', ', \App\Models\Lead::SOURCES) }}</p>
            <a class="btn btn-soft" href="{{ route('leads.import.template') }}" download><i class="bi bi-download" aria-hidden="true"></i>ไฟล์ตัวอย่าง</a>
        </x-ui.card>
        <x-ui.card title="2. เลือกไฟล์ที่กรอกแล้ว" icon="upload">
            <form method="POST" action="{{ route('leads.import.check') }}" enctype="multipart/form-data" class="ux-form is-plain" novalidate>
                @csrf
                <x-ui.field name="file" label="ไฟล์ Excel" type="file" accept=".xlsx,.csv" hint=".xlsx หรือ .csv ไม่เกิน 500 รายและ 4 MB" req="เลือกไฟล์ก่อน" />
                <div class="text-end mt-3"><button type="submit" class="btn btn-primary">ตรวจไฟล์</button></div>
            </form>
        </x-ui.card>
    </div>
@else
    <x-ui.kpis :items="[['label' => 'ในไฟล์', 'num' => $R->count(), 'unit' => 'ราย', 'icon' => 'building', 'lead' => true], ['label' => 'พร้อมนำเข้า', 'num' => $ok, 'icon' => 'check-circle', 'tint' => 'success'], ['label' => 'ซ้ำ', 'num' => $dup, 'icon' => 'files', 'tint' => 'warning'], ['label' => 'ต้องแก้', 'num' => $bad, 'icon' => 'exclamation-circle', 'tint' => 'danger']]" />
    @if ($new)<div class="ux-note"><i class="bi bi-buildings" aria-hidden="true"></i><span class="grow">จะเพิ่มอุตสาหกรรมใหม่ {{ count($new) }} ชื่อ: {{ implode(', ', array_slice($new, 0, 12)) }}{{ count($new) > 12 ? ' และอื่น ๆ' : '' }} ถ้าสะกดผิดให้แก้ในไฟล์ก่อน</span></div>@endif
    <div class="d-flex flex-wrap gap-2 justify-content-end mb-3">
        <form method="POST" action="{{ route('leads.import.cancel') }}">@csrf @method('DELETE')<button type="submit" class="btn btn-light">เลือกไฟล์ใหม่</button></form>
        @if ($ok)<form method="POST" action="{{ route('leads.import.store') }}" data-once>@csrf<button type="submit" class="btn btn-primary"><i class="bi bi-check-lg" aria-hidden="true"></i>นำเข้า {{ $ok }} ราย{{ $R->count() > $ok ? ' ข้าม '.($R->count() - $ok).' ราย' : '' }}</button></form>@endif
    </div>
    <div class="ui-table-wrap"><div class="table-responsive"><table class="table ui-table ux-rows">
        <thead><tr><th>บริษัท</th><th>แถว</th><th>ผู้ติดต่อ</th><th>ผู้ดูแล</th><th>ผลตรวจ</th></tr></thead>
        <tbody>@foreach ($R->sortBy(fn ($r) => $r['errors'] ? 0 : ($r['dup'] ? 1 : 2)) as $r)
            @php $d = $r['data']; @endphp
            <tr><td data-m="lead"><div class="t-cell"><div class="min-w-0"><b class="t-main">{{ $d['company'] ?: 'ไม่มีชื่อ' }}</b><span class="t-sub">แถว {{ $r['line'] }}{{ $d['industry'] ? ' · '.$d['industry'] : '' }}</span></div></div></td>
                <td>{{ $r['line'] }}</td><td><span class="t-main">{{ $d['c_name'] ?: '-' }}</span><span class="t-sub">{{ $d['c_phone'] ?: $d['c_email'] }}</span></td><td>{{ $owners[$d['owner_id']] ?? $d['owner'] }}</td>
                <td data-m="tag">@if ($r['errors'])<span class="text-danger small dl-wrap">{{ implode(' / ', $r['errors']) }}</span>@elseif ($r['dup'])<span class="dl-dup small dl-wrap">{{ $r['dup'] }}</span>@else<x-ui.pill tone="success" icon="check-circle">พร้อม</x-ui.pill>@endif</td></tr>
        @endforeach</tbody>
    </table></div></div>
@endif
@endsection
