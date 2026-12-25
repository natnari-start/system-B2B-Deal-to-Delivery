@extends('layouts.admin')

@section('title', 'ทีมและคำเชิญ')

@section('content')
@php $ui = \App\Support\Ui\Ui::class; $filters = [['name' => 'role', 'label' => 'บทบาท', 'opts' => $roles]]; @endphp
<x-ui.head title="ทีมและคำเชิญ" icon="people" :sub="'สมาชิกของ '.$ws->name">
    <button type="button" class="btn btn-primary ux-hide-m" data-ux-form="#inviteForm"><i class="bi bi-person-plus" aria-hidden="true"></i>เชิญสมาชิก</button>
</x-ui.head>

@include('partials.link')

@if ($invites->isNotEmpty())
    <x-ui.card title="คำเชิญที่รอตอบรับ" icon="envelope-paper" class="mb-3">
        @foreach ($invites as $i)
            <div class="dl-ch">
                <x-ui.av :name="$i->email" />
                <span class="min-w-0 flex-grow-1"><b>{{ $i->email }}</b><small>{{ $i->role->label }} · {{ $i->state() === 'expired' ? 'หมดอายุ' : 'ใช้ได้ถึง' }} {{ $ui::date($i->expires_at, 'time') }}</small></span>
                <x-ui.pill map="invite" :status="$i->state()" class="ux-hide-m" />
                <button type="button" class="ux-iconbtn" data-ux-post="{{ route('settings.team.renew', $i->id) }}" aria-label="ออกลิงก์ใหม่ให้ {{ $i->email }}" title="ออกลิงก์ใหม่"><i class="bi bi-arrow-repeat" aria-hidden="true"></i></button>
                <button type="button" class="ux-iconbtn" data-ux-post="{{ route('settings.team.cancel', $i->id) }}" data-ask="ยกเลิกคำเชิญของ {{ $i->email }} ?" data-ask-text="ลิงก์ที่ส่งไปแล้วจะใช้ไม่ได้" aria-label="ยกเลิกคำเชิญของ {{ $i->email }}" title="ยกเลิกคำเชิญ"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
            </div>
        @endforeach
    </x-ui.card>
@endif

<x-ui.list key="team" unit="คน" side>
    <x-slot:filter><x-ui.filter ph="ค้นหาชื่อ อีเมล หรือเบอร์โทร" :fields="$filters" /></x-slot:filter>
    <x-slot:chips><x-ui.chips :fields="$filters" /></x-slot:chips>
    <div class="ui-table-wrap">
        @if ($rows->isEmpty())
            @if ($ui::q('q').$ui::q('role') !== '')
                <x-ui.empty icon="search" title="ไม่พบสมาชิกที่ค้นหา" text="ลองใช้คำอื่น หรือเอาตัวกรองออก"><a class="btn btn-soft" href="{{ url()->current() }}">ล้างตัวกรอง</a></x-ui.empty>
            @else
                <x-ui.empty icon="people" title="ยังไม่มีสมาชิก" text="เจ้าของระบบเข้าได้ทุกพื้นที่ จึงไม่อยู่ในรายชื่อนี้"><button type="button" class="btn btn-primary" data-ux-form="#inviteForm">เชิญคนแรก</button></x-ui.empty>
            @endif
        @else
            <div class="table-responsive">
                <table class="table ui-table ux-rows">
                    <thead><tr><x-ui.th sort="name">สมาชิก</x-ui.th><x-ui.th>บทบาท</x-ui.th><x-ui.th col="เบอร์โทร">เบอร์โทร</x-ui.th><x-ui.th sort="login" col="เข้าใช้ล่าสุด">เข้าใช้ล่าสุด</x-ui.th><x-ui.th>สถานะ</x-ui.th></tr></thead>
                    <tbody>
                        @foreach ($rows as $u)
                            <tr data-id="{{ $u->id }}" data-panel="{{ route('settings.team.panel', $u->id) }}" tabindex="0">
                                <td data-m="lead"><div class="t-cell"><x-ui.av :name="$u->name" /><div class="min-w-0"><b class="t-main" title="{{ $u->name }}">{{ $u->name }}</b><span class="t-sub">{{ $u->email }}</span></div></div></td>
                                <td data-m="end">{{ $roles[$u->pivot->role_id] ?? '-' }}</td>
                                <td>{{ $u->phone ?: '-' }}</td>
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

<x-ui.fab label="เชิญสมาชิก" icon="person-plus" form="#inviteForm" />
<x-ui.modal id="inviteForm" title="เชิญสมาชิก" :action="route('settings.team.invite')" :ok="$mailOn ? 'ส่งคำเชิญ' : 'สร้างลิงก์เชิญ'" icon="send">
    <x-ui.field name="email" label="อีเมล" type="email" req max="120" wide :hint="$mailOn ? 'ระบบส่งลิงก์ให้ทางอีเมล และแสดงลิงก์ให้คัดลอกด้วย' : 'ยังไม่ได้ตั้งอีเมลของระบบ จะได้ลิงก์ไปส่งเองทาง LINE'" />
    <x-ui.field name="role_id" label="บทบาทใน {{ $ws->name }}" type="opts" :opts="$roles" req="เลือกบทบาท" />
</x-ui.modal>
<x-ui.modal id="roleForm" title="เปลี่ยนบทบาท">
    <x-ui.field name="role_id" id="r_role" label="บทบาทใน {{ $ws->name }}" type="opts" :opts="$roles" req="เลือกบทบาท" />
</x-ui.modal>
@endsection
