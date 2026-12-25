@extends('layouts.admin')

@section('title', 'อีเมล')

@section('content')
@php $ui = \App\Support\Ui\Ui::class; $filters = [['name' => 'by', 'label' => 'คนเขียน', 'opts' => ['me' => 'ฉัน']]]; @endphp
<x-ui.head title="อีเมล" icon="envelope" sub="ร่างที่ยังไม่ส่งและฉบับที่ส่งถึงลูกค้าแล้ว เริ่มเขียนจากหน้าลีดหรือจากสายที่บันทึกไว้" />
<x-ui.list key="emails" unit="ฉบับ" side>
    <x-slot:kpis><x-ui.kpis :items="[['label' => 'ร่างที่ยังไม่ส่ง', 'num' => $n['draft'], 'unit' => 'ฉบับ', 'icon' => 'pencil-square', 'lead' => true, 'key' => 'draft'], ['label' => 'รอเตรียมเอกสาร', 'num' => $n['todo'], 'icon' => 'file-earmark-plus', 'tint' => 'warning', 'key' => 'todo'], ['label' => 'ส่งเดือนนี้', 'num' => $n['month'], 'icon' => 'send-check', 'tint' => 'success', 'key' => 'sent']]" /></x-slot:kpis>
    <x-slot:filter><x-ui.filter ph="ค้นหาหัวเรื่อง ผู้รับ หรือบริษัท" :fields="$filters" :cols="false" /></x-slot:filter>
    <x-slot:chips><x-ui.chips :fields="$filters" /></x-slot:chips>
    <div class="ui-table-wrap">
        @if ($rows->isEmpty())<x-ui.empty icon="envelope" :title="request()->query() ? 'ไม่พบอีเมล' : 'ยังไม่มีอีเมล'" text="บันทึกการโทรแล้วกดร่างอีเมล ระบบสรุปสิ่งที่คุยให้ก่อน" />
        @else
            <div class="table-responsive"><table class="table ui-table ux-rows">
                <thead><tr><th>หัวเรื่อง</th><th>บริษัท</th><th>สถานะ</th><th>คนเขียน</th><th class="text-end">เวลา</th></tr></thead>
                <tbody>@foreach ($rows as $e)<tr data-id="{{ $e->id }}" data-panel="{{ route('emails.panel', $e) }}" tabindex="0"><td data-m="lead"><div class="min-w-0"><b class="t-main">{{ $e->subject ?: 'ยังไม่มีหัวเรื่อง' }}</b><span class="t-sub">{{ $e->to_name ? 'ถึง '.$e->to_name : 'ยังไม่เลือกผู้รับ' }}</span><span class="t-sub d-md-none">{{ $e->lead->company }}</span></div></td><td>{{ $e->lead->company }}</td><td data-m="tag"><x-ui.pill map="email" :status="$e->status" /></td><td>{{ $e->author?->name ?? '-' }}</td><td class="text-end" data-m="end">{{ $ui::date($e->sent_at ?? $e->updated_at, 'time') }}</td></tr>@endforeach</tbody>
            </table></div><x-ui.pager :page="$rows" unit="ฉบับ" />
        @endif
    </div>
</x-ui.list>
@endsection
