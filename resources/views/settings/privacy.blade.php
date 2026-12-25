@extends('layouts.admin')

@section('title', 'แจ้งเจ้าของข้อมูล')

@section('content')
<x-ui.head title="แจ้งเจ้าของข้อมูล" icon="shield-check" sub="บทพูดที่เซลส์อ่านในสายแรก เมื่อได้ชื่อและเบอร์มาจากแหล่งอื่น ไม่ใช่เจ้าตัวให้เอง" />
<div class="ui-row c-8-4 dl-top">
    <x-ui.card title="บทพูด" icon="chat-quote">
        <form method="POST" action="{{ route('settings.privacy.update') }}" class="ux-form is-plain" novalidate>
            @csrf @method('PUT')
            <div class="ux-fields">
                <x-ui.field name="script" label="บทพูด" type="textarea" rows="7" req max="1500" :value="$script" hint="คำในวงเล็บปีกกาถูกแทนให้เอง" />
                <x-ui.field name="contact" label="ช่องทางขอดูหรือลบข้อมูล" max="200" :value="setting('privacy.contact')" ph="เช่น privacy@example.com" hint="เว้นว่างใช้อีเมลขององค์กร" />
                <x-ui.field name="url" label="ลิงก์ประกาศความเป็นส่วนตัว" en max="300" :value="setting('privacy.url')" ph="https://" />
            </div>
            <div class="text-end mt-3"><button type="submit" class="btn btn-primary"><i class="bi bi-check-lg" aria-hidden="true"></i>บันทึกบทพูด</button></div>
        </form>
    </x-ui.card>
    <x-ui.card title="คำที่ใช้ได้" icon="braces">
        <ul class="ui-kv">@foreach (['{ผู้พูด}' => 'ชื่อเซลส์', '{องค์กร}' => 'ชื่อองค์กร', '{ผู้ติดต่อ}' => 'ชื่อลูกค้า', '{ที่มา}' => 'ได้ข้อมูลจากไหน', '{ช่องทาง}' => 'ช่องทางด้านซ้าย'] as $k => $v)<li><span>{{ $k }}</span><b>{{ $v }}</b></li>@endforeach</ul>
        <p class="mb-0 text-muted">ข้อความตั้งต้นเป็นตัวอย่าง ให้ผู้รู้กฎหมายตรวจก่อนใช้จริง</p>
    </x-ui.card>
</div>
@php $ui = \App\Support\Ui\Ui::class; @endphp
<div class="ui-row c-8-4 mt-3" id="keep">
    <x-ui.card title="ลบข้อมูลผู้ติดต่อที่ไม่เคลื่อนไหว" icon="person-x">
        <form method="POST" action="{{ route('settings.privacy.keep') }}" class="ux-form is-plain" novalidate>
            @csrf @method('PUT')
            <div class="ux-fields">
                <x-ui.field name="months" label="ไม่ได้ติดต่อนานเกิน" type="select" req :value="$months" :opts="[0 => 'ไม่ลบอัตโนมัติ'] + collect([12 => '1 ปี', 24 => '2 ปี', 36 => '3 ปี', 60 => '5 ปี'])->map(fn ($t, $m) => $t.' (ตอนนี้เข้าเกณฑ์ '.$try[array_search($m, [12, 24, 36, 60])].' คน)')->all()" hint="ลบแล้วกู้คืนไม่ได้ ระบบเตือนก่อน 7 วัน" />
                <x-ui.field name="keep_won" label="เก็บข้อมูลลูกค้าที่ซื้อแล้ว" type="switch" :value="\App\Services\Forget::keepWon() ? 1 : 0" hint="ปิดแล้วลูกค้าที่ส่งมอบและชำระครบจะเข้าเกณฑ์ด้วย" />
            </div>
            <div class="text-end mt-3"><button type="submit" class="btn btn-primary"><i class="bi bi-check-lg" aria-hidden="true"></i>บันทึกการเก็บข้อมูล</button></div>
        </form>
        @if ($months)
            <hr>
            @if ($starts?->isFuture())<p class="mb-2"><i class="bi bi-calendar-event me-1" aria-hidden="true"></i>เริ่มลบวันที่ {{ $ui::date($starts, 'long') }}</p>@endif
            <p class="mb-2"><b>จะถูกลบใน 7 วัน {{ number_format($due) }} คน</b></p>
            @foreach ($rows as $c)<div class="file-row"><div class="grow"><b>{{ $c->name }}</b><small>{{ $c->lead->company }} · {{ $c->workspace->name }}</small></div></div>@endforeach
            @if ($due > $rows->count())<p class="small text-muted mt-2 mb-0">และอีก {{ number_format($due - $rows->count()) }} คน</p>@endif
        @endif
    </x-ui.card>
    <x-ui.card title="ลบอะไร เก็บอะไร" icon="list-check">
        <ul class="ui-kv">@foreach (['ชื่อ เบอร์ อีเมล' => 'ลบ', 'ชื่อในโน้ตและอีเมลเก่า' => 'แทนด้วย "ผู้ติดต่อ"', 'จำนวนสาย ดีล ยอดเงิน' => 'เก็บ', 'รายชื่อห้ามติดต่อ' => 'เก็บเป็นรหัส'] as $k => $v)<li><span>{{ $k }}</span><b>{{ $v }}</b></li>@endforeach</ul>
        <p class="mb-0 text-muted">ไม่ลบลีดที่มีดีลเปิดอยู่ งานค้าง หรือยอดค้างชำระ ชื่อเล่นที่พิมพ์ในโน้ตและข้อความในไฟล์แนบระบบหาไม่เจอ ต้องลบเอง</p>
    </x-ui.card>
</div>
@endsection
