@extends('layouts.admin')

@section('title', 'บัญชีผู้ใช้')

@section('content')
@php $ui = \App\Support\Ui\Ui::class; $filters = [['name' => 'ws', 'label' => 'พื้นที่ทำงาน', 'opts' => $spaces]]; @endphp
<x-ui.head title="บัญชีผู้ใช้" icon="person-gear" sub="ทุกคนในระบบ ปิดบัญชีหรือออกลิงก์ตั้งรหัสผ่านได้ที่นี่">
    <a class="btn btn-soft" href="{{ route('settings.team.index') }}"><i class="bi bi-person-plus" aria-hidden="true"></i>เพิ่มคนที่หน้าทีม</a>
</x-ui.head>

@include('partials.link')

<x-ui.list key="users" unit="คน" side>
    <x-slot:kpis><x-ui.kpis :items="[
        ['label' => 'บัญชีทั้งหมด', 'num' => (int) $sum->n, 'unit' => 'คน', 'icon' => 'people', 'lead' => true, 'key' => ''],
        ['label' => 'เจ้าของระบบ', 'num' => (int) $sum->o, 'unit' => 'คน', 'icon' => 'star', 'tint' => 'warning', 'key' => 'owner'],
        ['label' => 'ไม่มีพื้นที่ทำงาน', 'num' => $none, 'unit' => 'คน', 'icon' => 'question-circle', 'tint' => 'info', 'key' => 'none'],
        ['label' => 'ปิดบัญชีแล้ว', 'num' => (int) $sum->x, 'unit' => 'คน', 'icon' => 'pause-circle', 'tint' => 'danger', 'key' => 'off'],
    ]" /></x-slot:kpis>
    <x-slot:filter><x-ui.filter ph="ค้นหาชื่อ อีเมล หรือเบอร์โทร" :fields="$filters" /></x-slot:filter>
    <x-slot:chips><x-ui.chips :fields="$filters" /></x-slot:chips>
    <div class="ui-table-wrap">
        @if ($rows->isEmpty())
            <x-ui.empty icon="search" title="ไม่พบบัญชีที่ค้นหา" text="ลองใช้คำอื่น หรือเอาตัวกรองออก"><a class="btn btn-soft" href="{{ url()->current() }}">ล้างตัวกรอง</a></x-ui.empty>
        @else
            <div class="table-responsive">
                <table class="table ui-table ux-rows">
                    <thead><tr><x-ui.th sort="name">ผู้ใช้</x-ui.th><x-ui.th>พื้นที่ทำงาน</x-ui.th><x-ui.th sort="login" col="เข้าใช้ล่าสุด">เข้าใช้ล่าสุด</x-ui.th><x-ui.th>สถานะ</x-ui.th></tr></thead>
                    <tbody>
                        @foreach ($rows as $u)
                            <tr data-id="{{ $u->id }}" data-panel="{{ route('settings.users.panel', $u) }}" tabindex="0">
                                <td data-m="lead"><div class="t-cell"><x-ui.av :name="$u->name" /><div class="min-w-0"><b class="t-main" title="{{ $u->name }}">{{ $u->name }}</b><span class="t-sub">{{ $u->email }}</span></div></div></td>
                                <td>{{ $u->isOwner() ? 'ทุกพื้นที่' : ($u->workspaces->pluck('name')->implode(', ') ?: '-') }}</td>
                                <td>{{ $u->last_login_at ? $ui::date($u->last_login_at, 'time') : 'ยังไม่เคยเข้า' }}</td>
                                <td data-m="tag"><x-ui.pill map="active" :status="$u->is_active" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-ui.pager :page="$rows" unit="คน" />
        @endif
    </div>
</x-ui.list>

<x-ui.modal id="userEdit" title="แก้ไขบัญชี">
    <x-ui.field name="name" label="ชื่อ" req max="120" wide />
    <x-ui.field name="email" label="อีเมล" type="email" req max="120" hint="ใช้เข้าสู่ระบบ" />
    <x-ui.field name="phone" label="เบอร์โทร" type="phone" />
    <x-ui.field name="is_owner" label="เจ้าของระบบ" type="opts" :opts="['0' => 'ไม่ใช่', '1' => 'เป็นเจ้าของระบบ']" value="0" hint="เจ้าของระบบเห็นทุกพื้นที่และแก้ได้ทุกอย่าง" />
</x-ui.modal>
@endsection
