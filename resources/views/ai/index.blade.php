@extends('layouts.admin')

@section('title', 'คำแนะนำ AI')

@section('content')
@php $D = \App\Support\Ui\Ui::class; $S = \App\Models\Deal::STAGES; $filters = [['name' => 'who', 'label' => 'ของใคร', 'all' => 'ของฉัน', 'opts' => ['all' => 'ทั้งทีม']]]; @endphp
<x-ui.head title="คำแนะนำ AI" icon="stars" sub="วิเคราะห์ดีลจากหลักฐานที่ทีมบันทึก เทียบกับคู่มือขายฉบับที่ใช้อยู่" />
@unless ($on)<div class="ux-note"><i class="bi bi-info-circle" aria-hidden="true"></i><span class="grow"><b>ยังไม่ได้เปิดใช้ AI</b> ใช้แนวทางจากคู่มือขายในหน้าดีลได้ตามปกติ {{ auth()->user()->isOwner() ? '' : 'ให้เจ้าของระบบใส่คีย์ที่หน้าตั้งค่า' }}</span>@if (auth()->user()->isOwner())<a class="btn btn-sm btn-light" href="{{ route('settings.ai') }}">ตั้งค่า AI</a>@endif</div>@endunless
<x-ui.list key="ai" unit="ดีล">
    <x-slot:filter><x-ui.filter ph="ค้นหาชื่อดีลหรือบริษัท" :fields="$filters" :cols="false" /></x-slot:filter>
    <x-slot:chips><x-ui.chips :fields="$filters" /></x-slot:chips>
    <div class="ui-table-wrap">@if ($rows->isEmpty())<x-ui.empty icon="stars" title="ไม่มีดีลให้วิเคราะห์" text="เปิดดีลจากหน้าลีดที่กำลังคุยก่อน หรือเปลี่ยนตัวกรองเป็นทั้งทีม"><a class="btn btn-soft" href="{{ route('deals.index') }}">ดูดีลทั้งหมด</a></x-ui.empty>
    @else<div class="table-responsive"><table class="table ui-table ux-rows"><thead><tr><x-ui.th>ดีล</x-ui.th><x-ui.th>ขั้น</x-ui.th><x-ui.th>ภาพรวมล่าสุด</x-ui.th><x-ui.th>วิเคราะห์เมื่อ</x-ui.th></tr></thead><tbody>@foreach ($rows as $d)@php $r = $runs->get($d->id); @endphp
        <tr data-id="{{ $d->id }}" data-href="{{ route('deals.show', $d) }}#ai" tabindex="0"><td data-m="lead"><div class="t-cell"><x-ui.av :name="$d->lead->company" /><div class="min-w-0"><b class="t-main">{{ $d->name }}</b><span class="t-sub">{{ $d->lead->company }}</span>@if ($r)<span class="t-sub dl-wrap d-md-none">{{ \Illuminate\Support\Str::limit($r->answer()['summary'] ?? '', 90) }}</span>@endif</div></div></td><td data-m="tag"><x-ui.pill tone="info">{{ $S[$d->stage][0] }}</x-ui.pill></td><td class="dl-wrap">{{ $r ? \Illuminate\Support\Str::limit($r->answer()['summary'] ?? '', 160) : '-' }}</td><td data-m="end">{{ $r ? $D::date($r->finished_at) : 'ยังไม่เคย' }}</td></tr>@endforeach</tbody></table></div><x-ui.pager :page="$rows" unit="ดีล" />@endif</div>
</x-ui.list>
@endsection
