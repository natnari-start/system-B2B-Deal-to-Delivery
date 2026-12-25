@extends('layouts.admin')

@section('title', 'AI')

@section('content')
@php $J = \App\Models\AiRun::JOBS; $m = setting('ai.model'); $pct = $cap > 0 ? min(100, round($spent / $cap * 100)) : 100; @endphp
<x-ui.head title="AI" icon="stars" sub="ช่วยร่างบรีฟ แยกโน้ต ร่างอีเมล และวิเคราะห์ดีล ไม่ตั้งก็ทำทุกงานด้วยมือได้" />
<div class="ui-row c-8-4 dl-top">
    <div class="min-w-0 d-grid gap-3 align-content-start">
        <x-ui.card title="1. คีย์ OpenRouter" icon="key">
            <x-slot:more>@if ($has)<x-ui.pill tone="success" icon="check2">ใส่แล้ว</x-ui.pill>@else<x-ui.pill tone="muted">ยังไม่ใส่</x-ui.pill>@endif</x-slot:more>
            <form method="POST" action="{{ route('settings.ai.key') }}" class="ux-form is-plain" novalidate>@csrf @method('PUT')<div class="ux-fields"><x-ui.field name="key" label="คีย์" type="password" max="300" req wide :hint="$has ? 'เก็บไว้แล้ว ใส่ใหม่เมื่อต้องการเปลี่ยน' : 'เก็บแบบเข้ารหัส ไม่แสดงซ้ำ ระบบตรวจกับ OpenRouter ก่อนบันทึก'" /></div>
                <div class="dl-acts mt-3"><button type="submit" class="btn {{ $has ? 'btn-light' : 'btn-primary' }}">ตรวจและบันทึกคีย์</button>@if ($has)<button type="button" class="btn btn-light" data-ux-post="{{ route('settings.ai.off') }}" data-ask="ลบคีย์ AI ?" data-ask-text="ปุ่ม AI จะหายจากทุกหน้า ผลเก่ายังเปิดดูได้">ลบคีย์</button>@endif</div></form>
        </x-ui.card>
        @if ($has)<x-ui.card title="2. โมเดลและเพดาน" icon="sliders">
            <x-slot:more>@if ($on)<x-ui.pill tone="success" icon="check2">เปิดใช้อยู่</x-ui.pill>@else<x-ui.pill tone="muted">ยังไม่เปิดใช้</x-ui.pill>@endif</x-slot:more>
            @if ($error)<div class="ux-note t-danger"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i><span class="grow">{{ $error }}</span></div>@endif
            <form method="POST" action="{{ route('settings.ai.update') }}" class="ux-form is-plain" novalidate>@csrf @method('PUT')<div class="ux-fields">
                <x-ui.field name="model" label="โมเดล" type="combo" :opts="collect($models)->map(fn ($x, $id) => ['value' => $id, 'label' => $x['name'], 'sub' => $id.' · เข้า $'.$x['in'].' ออก $'.$x['out'].' ต่อล้านโทเค็น'])->values()->all()" :value="$m" req="เลือกโมเดล" wide ph="ค้นหาชื่อโมเดล" :hint="'แสดงเฉพาะโมเดลที่มีผู้ให้บริการแบบไม่เก็บข้อความ และตอบตามรูปแบบที่ระบบตรวจได้ '.count($models).' โมเดล'" />
                <x-ui.field name="cap" label="เพดานต่อเดือนของทั้งระบบ" unit="ดอลลาร์" en :value="setting('ai.cap', '10')" req max="8" /><x-ui.field name="daily" label="ใช้ได้ต่อคนต่อวัน" type="int" unit="ครั้ง" :value="setting('ai.daily', '30')" req max="4" />
                <x-ui.field name="on" label="เปิดใช้ AI" type="switch" :value="setting('ai.on', '1')" hint="ปิดชั่วคราวได้โดยไม่ต้องลบคีย์" />
            </div><div class="dl-acts mt-3"><button type="submit" class="btn btn-primary"><i class="bi bi-check-lg" aria-hidden="true"></i>บันทึก</button>@if ($m)<button type="button" class="btn btn-light" data-ux-post="{{ route('settings.ai.test') }}"><i class="bi bi-play-circle" aria-hidden="true"></i>ทดสอบโมเดลนี้</button>@endif<button type="button" class="btn btn-light" data-ux-post="{{ route('settings.ai.refresh') }}">อัปเดตรายชื่อ</button></div></form>
        </x-ui.card>@endif
        <x-ui.card title="ใช้ไปเดือนนี้" icon="bar-chart">
            <div class="dl-rd is-big"><span class="dl-ready"><i style="width:{{ $pct }}%"></i></span><b>${{ number_format($spent, 2) }} จาก ${{ number_format($cap, 2) }}</b></div>
            @if ($jobs->isEmpty())<p class="text-muted mb-0">ยังไม่มีการใช้งาน</p>@else<div class="table-responsive"><table class="table mb-0"><thead><tr><th>งาน</th><th class="text-end">ครั้ง</th><th class="text-end">กดใช้</th><th class="text-end">ไม่สำเร็จ</th><th class="text-end">ดอลลาร์</th></tr></thead><tbody>@foreach ($J as $k => [$t])@if ($x = $jobs->get($k))<tr><td>{{ $t }}</td><td class="text-end">{{ $x->n }}</td><td class="text-end">{{ $x->u }}</td><td class="text-end">{{ $x->f }}</td><td class="text-end">{{ number_format($x->c / 1e6, 3) }}</td></tr>@endif @endforeach</tbody></table></div>
            <h3 class="dl-h">ใครใช้บ้าง</h3>@foreach ($people as $x)<div class="dl-ch"><span class="min-w-0 flex-grow-1"><b>{{ $x->name }}</b></span><span>{{ $x->n }} ครั้ง ${{ number_format($x->c / 1e6, 3) }}</span></div>@endforeach @endif
        </x-ui.card>
    </div>
    <div class="min-w-0 d-grid gap-3 align-content-start">
        <x-ui.card title="ทำอย่างไร" icon="lightbulb"><ol class="dl-ol mb-0"><li>สมัคร OpenRouter แล้วเติมเครดิต</li><li>สร้างคีย์ใหม่สำหรับระบบนี้โดยเฉพาะ ตั้งวงเงินของคีย์ไว้ด้วย</li><li>วางคีย์ที่นี่ เลือกโมเดล แล้วกดทดสอบโมเดลนี้</li></ol></x-ui.card>
        <x-ui.card title="ส่งอะไรออกไปบ้าง" icon="shield-check"><ul class="dl-qs"><li><i class="bi bi-check2" aria-hidden="true"></i>ชื่อบริษัท หลักฐาน และโน้ตที่ทีมบันทึก</li><li><i class="bi bi-x-lg" aria-hidden="true"></i>ชื่อ เบอร์ และอีเมลของผู้ติดต่อถูกแทนด้วยป้าย</li><li><i class="bi bi-x-lg" aria-hidden="true"></i>ลีดที่ห้ามติดต่อไม่ถูกส่ง</li></ul><p class="text-muted mt-3 mb-0">ข้อมูลไปประมวลผลนอกประเทศ ชื่อคนที่ไม่อยู่ในทะเบียนผู้ติดต่อยังหลุดไปได้ ทุกปุ่มจึงมีดูข้อความก่อนส่ง</p></x-ui.card>
    </div>
</div>
@endsection
