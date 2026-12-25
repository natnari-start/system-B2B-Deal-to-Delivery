@extends('layouts.admin')

@section('title', 'พื้นที่ทำงาน')

@section('content')
@php $ui = \App\Support\Ui\Ui::class; $filters = [['name' => 'status', 'label' => 'สถานะ', 'opts' => \App\Support\Ui\Status::opts('active')]]; @endphp
<x-ui.head title="พื้นที่ทำงาน" icon="layers" sub="แยกข้อมูลของแต่ละทีม คนนอกพื้นที่มองไม่เห็นกัน">
    <button type="button" class="btn btn-primary ux-hide-m" data-ux-form="#spaceForm"><i class="bi bi-plus-lg" aria-hidden="true"></i>เพิ่มพื้นที่ทำงาน</button>
</x-ui.head>

<x-ui.list key="spaces" unit="พื้นที่">
    <x-slot:filter><x-ui.filter ph="ค้นหาชื่อหรือรหัส" :fields="$filters" :cols="false" /></x-slot:filter>
    <x-slot:chips><x-ui.chips :fields="$filters" /></x-slot:chips>
    <div class="ui-table-wrap">
        @if ($rows->isEmpty())
            <x-ui.empty icon="search" title="ไม่พบพื้นที่ที่ค้นหา" text="ลองใช้คำอื่น หรือเอาตัวกรองออก"><a class="btn btn-soft" href="{{ url()->current() }}">ล้างตัวกรอง</a></x-ui.empty>
        @else
            <div class="table-responsive">
                <table class="table ui-table ux-rows">
                    <thead><tr><x-ui.th sort="name">พื้นที่ทำงาน</x-ui.th><x-ui.th sort="code">รหัส</x-ui.th><x-ui.th class="text-end">สมาชิก</x-ui.th><x-ui.th class="text-end">คำเชิญค้าง</x-ui.th><x-ui.th>สถานะ</x-ui.th><x-ui.th class="text-end">จัดการ</x-ui.th></tr></thead>
                    <tbody>
                        @foreach ($rows as $b)
                            <tr data-id="{{ $b->id }}">
                                <td data-m="lead"><div class="t-cell"><div class="min-w-0"><b class="t-main" title="{{ $b->name }}">{{ $b->name }}</b><span class="t-sub">{{ $b->about ?: '-' }}</span></div></div></td>
                                <td>{{ $b->code }}</td>
                                <td class="text-end num">{{ $b->users_count }}</td>
                                <td class="text-end num">{{ $b->invitations_count }}</td>
                                <td data-m="tag"><x-ui.pill map="active" :status="$b->is_active" /></td>
                                <td class="text-end text-nowrap" data-m="end">
                                    <button type="button" class="ux-iconbtn" data-ux-form="#spaceForm" data-title="แก้ไข {{ $b->name }}" data-action="{{ route('settings.workspaces.update', $b) }}" data-method="PUT" data-values="{{ $ui::json($b->only(['code', 'name', 'about'])) }}" aria-label="แก้ไข {{ $b->name }}" title="แก้ไข"><i class="bi bi-pencil" aria-hidden="true"></i></button>
                                    <button type="button" class="ux-iconbtn" data-ux-post="{{ route('settings.workspaces.active', [$b, 'on' => $b->is_active ? 0 : 1]) }}" aria-label="{{ $b->is_active ? 'ปิด' : 'เปิด' }}ใช้งาน {{ $b->name }}" title="{{ $b->is_active ? 'ปิด' : 'เปิด' }}ใช้งาน"><i class="bi bi-{{ $b->is_active ? 'pause-circle' : 'play-circle' }}" aria-hidden="true"></i></button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-ui.pager :page="$rows" unit="พื้นที่" />
        @endif
    </div>
</x-ui.list>

<x-ui.fab label="เพิ่มพื้นที่ทำงาน" form="#spaceForm" />
<x-ui.modal id="spaceForm" title="เพิ่มพื้นที่ทำงาน" :action="route('settings.workspaces.store')">
    <x-ui.field name="name" label="ชื่อพื้นที่ทำงาน" req max="120" wide />
    <x-ui.field name="code" label="รหัส" req en max="6" ph="เช่น NORTH" hint="ตัวอังกฤษหรือตัวเลข ไม่เกิน 6 ตัว" />
    <x-ui.field name="about" label="รายละเอียด" type="textarea" max="300" ph="เช่น ดูแลลูกค้าภาคเหนือ" />
</x-ui.modal>
@endsection
