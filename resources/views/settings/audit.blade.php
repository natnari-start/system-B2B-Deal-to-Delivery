@extends('layouts.admin')

@section('title', 'บันทึกการใช้งาน')

@section('content')
@php $ui = \App\Support\Ui\Ui::class; @endphp
<x-ui.head title="บันทึกการใช้งาน" icon="clock-history" sub="ใครทำอะไร เมื่อไร แก้หรือลบรายการในหน้านี้ไม่ได้" />

<x-ui.list key="audit" side>
    <x-slot:filter><x-ui.filter ph="ค้นหารายละเอียด หรือชื่อผู้ใช้" :fields="$filters" :excel="route('settings.audit.export', request()->query())" /></x-slot:filter>
    <x-slot:chips><x-ui.chips :fields="$filters" /></x-slot:chips>
    <div class="ui-table-wrap">
        @if ($rows->isEmpty())
            <x-ui.empty icon="search" title="ไม่พบรายการ" text="ลองเปลี่ยนช่วงวันที่ หรือเอาตัวกรองออก"><a class="btn btn-soft" href="{{ url()->current() }}">ล้างตัวกรอง</a></x-ui.empty>
        @else
            <div class="table-responsive">
                <table class="table ui-table ux-rows">
                    <thead><tr><x-ui.th>รายละเอียด</x-ui.th><x-ui.th>ผู้ใช้</x-ui.th><x-ui.th col="เรื่อง">เรื่อง</x-ui.th><x-ui.th>เวลา</x-ui.th></tr></thead>
                    <tbody>
                        @foreach ($rows as $l)
                            <tr data-id="{{ $l->id }}" data-panel="{{ route('settings.audit.panel', $l) }}" tabindex="0">
                                <td data-m="lead"><div class="t-cell"><div class="min-w-0"><b class="t-main" title="{{ $l->description }}">{{ $l->description }}</b><span class="t-sub">{{ $l->user_name ?? 'ระบบ' }}</span></div></div></td>
                                <td>{{ $l->user_name ?? 'ระบบ' }}</td>
                                <td data-m="tag"><x-ui.pill :icon="$l->group()[1]">{{ $l->group()[0] }}</x-ui.pill></td>
                                <td class="text-nowrap" data-m="end">{{ $ui::date($l->created_at, 'time') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-ui.pager :page="$rows" :sizes="[20, 50, 100]" />
        @endif
    </div>
</x-ui.list>
@endsection
